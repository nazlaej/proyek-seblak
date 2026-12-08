<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('auth')->create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::connection('auth')->create('personal_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::connection('auth')->create('user_service_roles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('service', 32);
            $table->string('role', 32);
            $table->timestamps();
            $table->unique(['user_id', 'service']);
            $table->index(['service', 'role']);
        });

        Schema::connection('auth')->create('legacy_account_reviews', function (Blueprint $table): void {
            $table->id();
            $table->string('service', 32);
            $table->unsignedBigInteger('legacy_user_id');
            $table->foreignId('auth_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('review_status', 24)->default('pending');
            $table->string('reviewed_by', 191)->nullable()
                ->comment('Opaque reviewer identifier scoped by reviewer_type; intentionally has no foreign key.');
            $table->string('reviewer_type', 64)->nullable()
                ->comment('Namespace or identity source for reviewed_by; not limited to shared-auth users.');
            $table->text('review_reason')->nullable();
            $table->string('verification_evidence_ref', 1024)->nullable()
                ->comment('Reference to protected evidence; do not store document contents or secrets here.');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->unique(['service', 'legacy_user_id']);
            $table->index(['review_status', 'service']);
        });

        if (DB::connection('auth')->getDriverName() === 'mysql') {
            DB::connection('auth')->statement(<<<'SQL'
                ALTER TABLE `user_service_roles`
                ADD CONSTRAINT `chk_user_service_roles_service_role`
                CHECK (
                    (`service` = 'pesanan' AND `role` IN ('kasir', 'pemilik'))
                    OR (`service` = 'dapur' AND `role` IN ('dapur', 'pemilik'))
                    OR (`service` = 'pembukuan' AND `role` IN ('pembukuan', 'pemilik'))
                )
                SQL);

            DB::connection('auth')->statement(<<<'SQL'
                ALTER TABLE `legacy_account_reviews`
                ADD CONSTRAINT `chk_legacy_reviews_service_status`
                CHECK (
                    `service` IN ('pesanan', 'dapur', 'pembukuan')
                    AND `review_status` IN ('pending', 'approved', 'rejected', 'needs_verification')
                )
                SQL);

            DB::connection('auth')->statement(<<<'SQL'
                ALTER TABLE `legacy_account_reviews`
                ADD CONSTRAINT `chk_legacy_reviews_review_metadata`
                CHECK (
                    `review_status` = 'pending'
                    OR (
                        `reviewed_by` IS NOT NULL
                        AND CHAR_LENGTH(TRIM(`reviewed_by`)) > 0
                        AND `reviewer_type` IS NOT NULL
                        AND CHAR_LENGTH(TRIM(`reviewer_type`)) > 0
                        AND `reviewed_at` IS NOT NULL
                        AND `review_reason` IS NOT NULL
                        AND CHAR_LENGTH(TRIM(`review_reason`)) > 0
                        AND (
                            `review_status` NOT IN ('approved', 'rejected')
                            OR (
                                `verification_evidence_ref` IS NOT NULL
                                AND CHAR_LENGTH(TRIM(`verification_evidence_ref`)) > 0
                            )
                        )
                    )
                )
                SQL);
        }
    }

    public function down(): void
    {
        throw new LogicException('Shared authentication data is forward-only and must not be dropped by migration rollback.');
    }
};
