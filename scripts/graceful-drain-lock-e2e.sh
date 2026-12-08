#!/usr/bin/env bash

set -euo pipefail

project='graceful-drain-e2e'
pesanan_root="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
dapur_root="$(dirname "$pesanan_root")/layanan-dapur"
compose_file="$dapur_root/compose.e2e.yaml"
env_file="$dapur_root/.env.e2e"
override_file="${GRACEFUL_DRAIN_E2E_OVERRIDE:-/tmp/graceful-drain-e2e.override.yaml}"
database_container='graceful-drain-e2e-mysql-pesanan-1'
broker_container='graceful-drain-e2e-rabbitmq-e2e-1'
lock_wait_seconds=30
lock_sleep_seconds=180
original_lock_wait=''
holder_ids=()
consumer_ids=()

fail()
{
    printf 'FAIL: %s\n' "$1" >&2
    exit 1
}

[[ -f "$compose_file" && -f "$env_file" && -f "$override_file" ]] || fail 'Compose E2E, .env.e2e, atau override deadline sintetis tidak ditemukan.'

for container in "$database_container" "$broker_container"; do
    container_project="$(docker inspect -f '{{index .Config.Labels "com.docker.compose.project"}}' "$container" 2>/dev/null || true)"
    [[ "$container_project" == "$project" ]] || fail "$container bukan milik proyek Compose $project: $container"
done

compose=(docker compose -p "$project" --env-file "$env_file" -f "$compose_file" -f "$override_file")

db_root_query()
{
    docker exec "$database_container" sh -lc 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" "$MYSQL_DATABASE" -N -e "$1"' _ "$1"
}

db_app_query()
{
    docker exec "$database_container" sh -lc 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE" -N -e "$1"' _ "$1"
}

queue_state()
{
    docker exec "$broker_container" sh -lc 'rabbitmqctl list_queues -p "$RABBITMQ_DEFAULT_VHOST" name messages_ready messages_unacknowledged' \
        | awk '$1 == "pesanan.kitchen-status" { print $2, $3 }'
}

purge_source_queue()
{
    docker exec "$broker_container" sh -lc 'rabbitmqctl purge_queue -p "$RABBITMQ_DEFAULT_VHOST" pesanan.kitchen-status' >/dev/null
}

release_holders()
{
    for holder_id in "${holder_ids[@]}"; do
        db_root_query "KILL $holder_id" >/dev/null 2>&1 || true
    done
}

restore_lock_wait()
{
    if [[ -n "$original_lock_wait" ]]; then
        db_root_query "SET GLOBAL innodb_lock_wait_timeout=$original_lock_wait" >/dev/null 2>&1 || true
    fi
}

cleanup()
{
    release_holders
    restore_lock_wait
}
trap cleanup EXIT

original_lock_wait="$(db_root_query 'SELECT @@GLOBAL.innodb_lock_wait_timeout')"
[[ "$original_lock_wait" =~ ^[0-9]+$ ]] || fail 'Tidak dapat membaca nilai awal innodb_lock_wait_timeout E2E.'
db_root_query "SET GLOBAL innodb_lock_wait_timeout=$lock_wait_seconds" >/dev/null

start_consumer()
{
    local consumer_id
    consumer_id="$("${compose[@]}" run -d --no-deps pesanan-kitchen-consumer 2>/dev/null | tail -n 1)"
    [[ -n "$consumer_id" ]] || fail 'Consumer E2E tidak dapat dimulai.'
    consumer_ids+=("$consumer_id")
    consumer_project="$(docker inspect -f '{{index .Config.Labels "com.docker.compose.project"}}' "$consumer_id")"
    [[ "$consumer_project" == "$project" ]] || fail 'Consumer uji tidak berada di proyek E2E yang disetujui.'

    for _ in {1..80}; do
        if docker logs "$consumer_id" 2>&1 | grep -q 'Menunggu perintah perubahan status Dapur'; then
            return
        fi
        sleep 0.1
    done

    fail 'Consumer E2E tidak melaporkan siap.'
}

create_order()
{
    local suffix="$1"
    db_app_query "INSERT INTO orders (nama_pelanggan, nama_menu, jumlah, harga, total_harga, status, sumber_pesanan, created_at, updated_at) VALUES ('graceful-drain-e2e', 'lock-$suffix', 1, 1000, 1000, 'menunggu', 'lokal', NOW(), NOW()); SELECT LAST_INSERT_ID();" \
        | tail -n 1
}

start_row_lock()
{
    local order_id="$1"
    local sql="START TRANSACTION; SELECT id FROM orders WHERE id=$order_id FOR UPDATE; DO SLEEP($lock_sleep_seconds); COMMIT;"
    docker exec -d "$database_container" sh -lc 'mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE" -e "$1"' _ "$sql" >/dev/null

    for _ in {1..80}; do
        local holder_id
        holder_id="$(db_root_query "SELECT ID FROM information_schema.PROCESSLIST WHERE DB=DATABASE() AND INFO='DO SLEEP($lock_sleep_seconds)' LIMIT 1")"
        if [[ "$holder_id" =~ ^[0-9]+$ ]]; then
            holder_ids+=("$holder_id")
            return
        fi
        sleep 0.1
    done

    fail "Lock holder tidak mencapai bagian sleep untuk order $order_id."
}

publish_source_command()
{
    local consumer_id="$1"
    local order_id="$2"
    local command_id="$3"
    local php_code
    php_code="\$c = new PhpAmqpLib\\Connection\\AMQPStreamConnection(config(\"rabbitmq.host\"), config(\"rabbitmq.port\"), config(\"rabbitmq.user\"), config(\"rabbitmq.password\"), config(\"rabbitmq.vhost\")); \$ch = \$c->channel(); \$m = new PhpAmqpLib\\Message\\AMQPMessage(json_encode([\"event\"=>\"order.status_update_requested\",\"command_id\"=>\"$command_id\",\"order_id\"=>$order_id,\"expected_status\"=>\"menunggu\",\"status\"=>\"diterima\",\"actor\"=>[\"id\"=>7,\"name\"=>\"E2E\"],\"occurred_at\"=>now()->toISOString()]), [\"content_type\"=>\"application/json\",\"delivery_mode\"=>2]); \$ch->confirm_select(); \$ch->basic_publish(\$m,\"seblak.commands\",\"order.status_update_requested\",true,false); \$ch->wait_for_pending_acks_returns(5); \$ch->close(); \$c->close(); echo \"SOURCE_CONFIRMED\";"
    docker exec "$consumer_id" php artisan tinker --execute="$php_code" | grep -q 'SOURCE_CONFIRMED'
}

wait_for_lock_wait()
{
    local order_id="$1"

    for _ in {1..80}; do
        local waiting
        waiting="$(db_root_query "SELECT COUNT(*) FROM information_schema.PROCESSLIST WHERE DB=DATABASE() AND INFO LIKE '%orders%for update%' AND INFO LIKE '%$order_id%'")"
        if [[ "$waiting" =~ ^[1-9][0-9]*$ ]]; then
            return
        fi
        sleep 0.1
    done

    fail "Tidak melihat query consumer menunggu row lock order $order_id."
}

run_signal_case()
{
    local signal_name="$1"
    local signal_number="$2"
    local order_id
    local command_id
    local consumer_id
    local holder_id
    local state
    local before
    local after
    local row
    local deadline_reports
    local connections

    purge_source_queue
    order_id="$(create_order "$signal_name")"
    [[ "$order_id" =~ ^[0-9]+$ ]] || fail "Fixture order $signal_name gagal dibuat."
    start_row_lock "$order_id"
    holder_id="${holder_ids[-1]}"
    start_consumer
    consumer_id="${consumer_ids[-1]}"
    command_id="$(cat /proc/sys/kernel/random/uuid)"
    publish_source_command "$consumer_id" "$order_id" "$command_id"
    wait_for_lock_wait "$order_id"

    before="$(queue_state)"
    [[ "$before" == '0 1' ]] || fail "$signal_name: sebelum drain, status delivery broker '$before' bukan ready=0/unacked=1."
    printf '%s before-signal delivery: ready/unacked=%s\n' "$signal_name" "$before"

    docker exec "$consumer_id" sh -lc "kill -$signal_number 1"
    db_root_query "KILL $holder_id" >/dev/null
    holder_ids=("${holder_ids[@]/$holder_id}")

    for _ in {1..120}; do
        state="$(docker inspect -f '{{.State.Status}} {{.State.ExitCode}}' "$consumer_id")"
        [[ "$state" == exited\ * ]] && break
        sleep 0.1
    done

    [[ "$state" == 'exited 0' ]] || fail "$signal_name: consumer tidak keluar dengan kode 0 tanpa SIGKILL (status: $state)."

    row="$(db_root_query "SELECT CONCAT(status, ' ', (SELECT COUNT(*) FROM order_status_histories WHERE order_id=$order_id), ' ', (SELECT COUNT(*) FROM outbox_messages WHERE aggregate_id='$order_id')) FROM orders WHERE id=$order_id")"
    [[ "$row" == 'menunggu 0 0' ]] || fail "$signal_name: transaksi tidak rollback utuh (status/history/outbox: $row)."

    after="$(queue_state)"
    [[ "$after" == '1 0' ]] || fail "$signal_name: setelah koneksi ditutup, delivery tidak kembali ke antrean (ready/unacked: $after)."

    deadline_reports="$(docker logs "$consumer_id" 2>&1 | grep -c 'Deadline operasi telah terlampaui' || true)"
    [[ "$deadline_reports" == '1' ]] || fail "$signal_name: handler deadline tercatat $deadline_reports kali; diharapkan satu kali tanpa redelivery loop."

    connections="$(docker exec "$broker_container" sh -lc 'rabbitmqctl list_connections user vhost state channels' | awk '$1 == "warung_e2e" { count++ } END { print count+0 }')"
    [[ "$connections" == '0' ]] || fail "$signal_name: proses consumer keluar tetapi $connections koneksi E2E masih terbuka."

    printf '%s result: exit=%s, transaction=%s, before ready/unacked=%s, after ready/unacked=%s, deadline-reports=%s, live-connections=%s\n' \
        "$signal_name" "$state" "$row" "$before" "$after" "$deadline_reports" "$connections"
}

initial_queue_state="$(queue_state)"
[[ "$initial_queue_state" == '0 0' ]] || purge_source_queue
run_signal_case SIGTERM 15
run_signal_case SIGINT 2

printf 'PASS: SIGTERM and SIGINT lock-wait drain E2E cases completed in project %s.\n' "$project"
