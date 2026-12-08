import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const view = readFileSync(new URL('../resources/views/kasir.blade.php', import.meta.url), 'utf8');
const start = view.indexOf('function cartLineKey');
const end = view.indexOf('function restorePendingCheckout', start);
assert.notEqual(start, -1);
assert.notEqual(end, -1);
const helpers = view.slice(start, end);
const storedValues = new Map();
const context = vm.createContext({
    currentCashierId: 'cashier-a',
    pendingCheckout: null,
    sessionStorage: {
        getItem: (key) => storedValues.get(key) ?? null,
        setItem: (key, value) => storedValues.set(key, value),
        removeItem: (key) => storedValues.delete(key),
    },
});
vm.runInContext(helpers, context);

test('cart line keys merge equal menu and topping choices while keeping different toppings separate', () => {
    const menu = {kode: 'MENU001'};
    const plain = context.cartLineKey(menu, []);

    assert.equal(context.cartLineKey(menu, []), plain);
    assert.notEqual(context.cartLineKey(menu, [{topping_id: 7, jumlah: 1}]), plain);
    assert.equal(
        context.cartLineKey(menu, [{topping_id: 7, jumlah: 1}, {topping_id: 3, jumlah: 2}]),
        context.cartLineKey(menu, [{topping_id: 3, jumlah: 2}, {topping_id: 7, jumlah: 1}]),
    );
});

test('pending checkout is isolated by cashier account', () => {
    context.pendingCheckout = {
        cashier_id: 'cashier-a',
        key: 'a-key',
        payload: { nama_pelanggan: 'Pelanggan A', items: [] },
    };

    assert.equal(context.savePendingCheckout(), true);
    context.currentCashierId = 'cashier-b';

    assert.equal(context.readPendingCheckout(), null);
    assert.equal(storedValues.has('kasir.pendingCheckout.v1.cashier-a'), true);
    assert.equal(storedValues.has('kasir.pendingCheckout.v1.cashier-b'), false);
});

test('logout preserves unresolved state and another account cannot restore it', () => {
    context.currentCashierId = 'cashier-a';
    context.pendingCheckout = context.readPendingCheckout();
    const accountAState = context.pendingCheckout;

    context.pendingCheckout = null;
    context.currentCashierId = null;

    assert.equal(storedValues.has('kasir.pendingCheckout.v1.cashier-a'), true);
    context.currentCashierId = 'cashier-b';
    assert.equal(context.readPendingCheckout(), null);

    context.currentCashierId = 'cashier-a';
    assert.equal(context.readPendingCheckout().key, accountAState.key);

    const logoutHandler = view.slice(view.indexOf("document.getElementById('logout').addEventListener"));
    assert.match(logoutHandler, /pendingCheckout=null;cart\.clear\(\)/);
    assert.match(logoutHandler, /checkoutForm'\)\.reset\(\)/);
    assert.doesNotMatch(logoutHandler, /savePendingCheckout\(\)/);
});


function createCheckoutHarness() {
    class FakeElement {
        constructor(tagName = 'div') {
            this.tagName = tagName.toUpperCase();
            this.children = [];
            this.listeners = new Map();
            this.className = '';
            this.textContent = '';
            this.value = '';
            this.disabled = false;
            this.resetCount = 0;
            this.dataset = {};
            this.classList = {
                toggle: () => {},
                add: () => {},
                remove: () => {},
            };
        }

        append(...children) {
            this.children.push(...children);
        }

        replaceChildren(...children) {
            this.children = [...children];
        }

        addEventListener(name, callback) {
            this.listeners.set(name, callback);
        }

        setAttribute() {}

        click() {
            this.listeners.get('click')?.({currentTarget: this});
        }

        showModal() {}

        close() {}

        reset() {
            this.resetCount += 1;
        }
    }

    const elements = new Map();
    const getElement = (id) => {
        if (!elements.has(id)) {
            elements.set(id, new FakeElement());
        }

        return elements.get(id);
    };
    const storedValues = new Map();
    const requests = [];
    let apiHandler = async () => ({data: {id: 42, status: 'menunggu', status_pembayaran: 'menunggu_pembayaran', total_harga: 25000, metode_pembayaran: 'QRIS'}});
    let orderHistory = [];
    const menu = {
        kode: 'SEB001',
        nama_menu: 'Seblak',
        kategori: 'Makanan',
        harga: 12500,
        stok: 4,
        satuan: 'porsi',
    };

    getElement('checkoutForm');
    getElement('orders');
    getElement('ordersEmpty');
    getElement('message');
    getElement('menuSearch').value = '';
    getElement('orderSpiceLevel').value = '0';
    getElement('orderNote').value = '';
    getElement('sortMenu').value = 'name';
    getElement('customerName').value = '  Rani  ';
    getElement('paymentMethod').value = 'QRIS';

    const context = vm.createContext({
        currentCashierId: 'cashier-a',
        checkoutInFlight: false,
        pendingCheckout: null,
        selectedCategory: 'semua',
        menus: [menu],
        toppings: [],
        cart: new Map(),
        rupiah: new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0,
        }),
        timestamp: new Intl.DateTimeFormat('id-ID', {dateStyle: 'short', timeStyle: 'short'}),
        message: getElement('message'),
        productArt: () => new FakeElement('div'),
        updatePaymentNote: () => {},
        cartLineKey: (itemMenu, selectedToppings) => JSON.stringify([
            String(itemMenu.kode),
            [...selectedToppings].sort((left, right) => left.topping_id - right.topping_id),
        ]),
        crypto: {randomUUID: () => 'stable-idempotency-key'},
        sessionStorage: {
            getItem: (key) => storedValues.get(key) ?? null,
            setItem: (key, value) => storedValues.set(key, value),
            removeItem: (key) => storedValues.delete(key),
        },
        document: {
            getElementById: getElement,
            createElement: (tagName) => new FakeElement(tagName),
            querySelectorAll: () => [],
        },
        api: (path, options = {}) => {
            requests.push({path, options});

            if (path === '/api/v1/pesanan' && options.method === 'POST') {
                return apiHandler(path, options).then((response) => {
                    orderHistory = [response.data];
                    return response;
                });
            }

            if (path === '/api/v1/pesanan') {
                return Promise.resolve({data: orderHistory});
            }

            return Promise.resolve({data: []});
        },
        loadMenu: async () => {},
    });
    const menuStart = view.indexOf('function renderMenus()');
    const menuEnd = view.indexOf('async function loadMenu()', menuStart);
    const cartStart = view.indexOf('function changeCart(', menuEnd);
    const cartEnd = view.indexOf("document.getElementById('menuSearch').addEventListener", cartStart);
    const handlerStart = view.indexOf('async function handleCheckoutSubmit(event)');
    const handlerEnd = view.indexOf("\ndocument.getElementById('checkoutForm').addEventListener", handlerStart);
    const ordersStart = view.indexOf('async function loadOrders()', handlerEnd);
    const ordersEnd = view.indexOf("document.getElementById('reload').addEventListener", ordersStart);

    assert.notEqual(menuStart, -1);
    assert.notEqual(menuEnd, -1);
    assert.notEqual(cartStart, -1);
    assert.notEqual(cartEnd, -1);
    assert.notEqual(handlerStart, -1);
    assert.notEqual(handlerEnd, -1);
    assert.notEqual(ordersStart, -1);
    assert.notEqual(ordersEnd, -1);

    vm.runInContext([
        helpers,
        view.slice(menuStart, menuEnd),
        view.slice(cartStart, cartEnd),
        view.slice(handlerStart, handlerEnd),
        view.slice(ordersStart, ordersEnd),
    ].join('\n'), context);

    return {
        context,
        elements,
        requests,
        storedValues,
        setApiHandler(handler) {
            apiHandler = handler;
        },
    };
}

function getTextContent(element) {
    return element.textContent + element.children.map(getTextContent).join('');
}

function addMenuToCart(harness, quantity = 1) {
    const {context, elements} = harness;
    context.renderMenus();
    const menuCard = elements.get('menuGrid').children[0];
    const addButton = menuCard.children.find((element) => element.tagName === 'BUTTON');

    assert.ok(addButton);
    assert.equal(addButton.textContent, 'Tambah ke keranjang');

    addButton.click();

    for (let index = 1; index < quantity; index += 1) {
        elements.get('increaseOptionsQuantity').click();
    }

    elements.get('itemOptionsForm').listeners.get('submit')?.({preventDefault() {}});
}

test('checkout offers only cash and QRIS and discloses unverified QRIS payment', () => {
    const checkoutMarkup = view.match(/<form id="checkoutForm">[\s\S]*?<\/form>/)?.[0] || '';
    assert.match(checkoutMarkup, /<option value="tunai">Tunai<\/option>/);
    assert.match(checkoutMarkup, /<option value="QRIS">QRIS<\/option>/);
    assert.doesNotMatch(checkoutMarkup, /debit|transfer|e-wallet/i);
    assert.match(view, /Pembayaran QRIS/);
    assert.match(view, /Gambar QRIS resmi belum dikonfigurasi/);
    assert.match(view, /requestQrisReview/);
    assert.match(view, /pembayaran\/qris\/ajukan-konfirmasi/);
    assert.match(view, /status_pembayaran!=='menunggu_pembayaran'/);
    assert.match(view, /successQrisNotice/);
    assert.match(view, /Ajukan Verifikasi Pembayaran/);
    assert.match(view, /Menunggu Verifikasi Pembayaran/);
});

test('checkout preserves its form reference and records the order in history after success', async () => {
    const harness = createCheckoutHarness();
    const {context, elements, requests, storedValues} = harness;
    addMenuToCart(harness, 2);

    assert.equal(context.cart.size, 1);
    assert.equal(elements.get('cartCount').textContent, '2 item');
    assert.equal(elements.get('cartSubtotal').textContent, context.rupiah.format(25000));

    const event = {
        currentTarget: elements.get('checkoutForm'),
        preventDefault() {},
    };
    const checkout = context.handleCheckoutSubmit(event);
    event.currentTarget = null;
    await checkout;

    const postRequests = requests.filter((request) => request.options.method === 'POST');
    assert.equal(postRequests.length, 1);
    assert.equal(postRequests[0].path, '/api/v1/pesanan');
    assert.equal(postRequests[0].options.headers['Idempotency-Key'], 'stable-idempotency-key');
    assert.deepEqual(JSON.parse(postRequests[0].options.body), {
        nama_pelanggan: 'Rani',
        metode_pembayaran: 'QRIS',
        level_pedas: 0,
        catatan_pesanan: null,
        items: [{kode_menu: 'SEB001', jumlah: 2, level_pedas: 0, catatan: null}],
    });
    assert.equal(elements.get('checkoutForm').resetCount, 1);
    assert.equal(elements.get('cartCount').textContent, '0 item');
    assert.equal(elements.get('checkoutMessage').className, 'hidden');
    assert.equal(elements.get('checkoutMessage').textContent, '');
    assert.equal(elements.get('successOrderNumber').textContent, '#42');
    assert.equal(elements.get('successOrderStatus').textContent, 'Menunggu');
    assert.equal(elements.get('successPaymentMethod').textContent, 'QRIS');
    assert.equal(elements.get('successPaymentStatus').textContent, 'Menunggu Pembayaran');
    assert.equal(typeof elements.get('checkoutSuccess').showModal, 'function');
    assert.equal(elements.get('orders').children.length, 1);
    assert.match(getTextContent(elements.get('orders').children[0]), /#42/);
    assert.equal(storedValues.has('kasir.pendingCheckout.v1.cashier-a'), false);
});

test('adding quantity three keeps one line and identical configurations merge', () => {
    const harness = createCheckoutHarness();
    const {context, elements} = harness;

    addMenuToCart(harness, 3);
    addMenuToCart(harness, 1);

    assert.equal(context.cart.size, 1);
    assert.equal([...context.cart.values()][0].jumlah, 4);
    assert.equal(elements.get('cartCount').textContent, '4 item');
    assert.equal(elements.get('cartSubtotal').textContent, context.rupiah.format(50000));
});

test('decreasing the last unit removes the cart row and the remove action deletes the whole row', () => {
    const harness = createCheckoutHarness();
    const {context, elements} = harness;
    addMenuToCart(harness);
    const lineKey = [...context.cart.keys()][0];

    context.changeCart(lineKey, -1);
    assert.equal(context.cart.size, 0);
    assert.equal(elements.get('cartCount').textContent, '0 item');

    addMenuToCart(harness, 2);
    context.renderCart();
    const removeButton = elements.get('cartLines').children[0].children[1].children[2].children
        .find((element) => element.textContent === 'Hapus');
    removeButton.click();

    assert.equal(context.cart.size, 0);
    assert.equal(elements.get('cartCount').textContent, '0 item');
});

test('changing quantity preserves toppings and recalculates the item subtotal', () => {
    const {context} = createCheckoutHarness();
    const item = {
        menu: {kode: 'SEB001', nama_menu: 'Seblak', harga: 12500, stok: 4},
        jumlah: 1,
        toppings: [{topping_id: 7, jumlah: 2}],
    };
    context.toppings.push({id: 7, nama: 'Sosis', harga: 1000});
    context.cart.set('configured-line', item);

    context.changeCart('configured-line', 1);

    assert.equal(context.cart.get('configured-line').jumlah, 2);
    assert.deepEqual(context.cart.get('configured-line').toppings, [{topping_id: 7, jumlah: 2}]);
    assert.equal(context.cartItemSubtotal(context.cart.get('configured-line')), 29000);
});

test('checkout cart does not display topping details from legacy pending payloads', () => {
    const plain = createCheckoutHarness();
    addMenuToCart(plain);
    const plainLine = getTextContent(plain.elements.get('cartLines').children[0]);
    assert.doesNotMatch(plainLine, /Topping|Tanpa topping/);

    const configured = createCheckoutHarness();
    configured.context.toppings.push({id: 7, nama: 'Sosis', harga: 1000});
    configured.context.cart.set('topped-line', {
        menu: configured.context.menus[0],
        jumlah: 1,
        toppings: [{topping_id: 7, jumlah: 2}],
    });
    configured.context.renderCart();
    assert.doesNotMatch(getTextContent(configured.elements.get('cartLines').children[0]), /ToppingSosis × 2/);
});

test('checkout hides topping controls and omits toppings from new order payloads', async () => {
    const cartRenderer = view.slice(view.indexOf('function renderCart()'), view.indexOf("document.getElementById('orderSpiceLevel').addEventListener"));
    assert.doesNotMatch(cartRenderer, /Edit topping|openItemSettings/);
    assert.doesNotMatch(view, /itemSettings|itemSettingsForm|openItemSettings/);
    const itemOptionsDialog = view.match(/<dialog id="itemOptions"[\s\S]*?<\/dialog>/)?.[0] || '';
    assert.doesNotMatch(itemOptionsDialog, /topping/i);

    const checkout = createCheckoutHarness();
    const {context: checkoutContext, elements: checkoutElements, requests} = checkout;
    const secondMenu = {...checkoutContext.menus[0], kode: 'SEB002', nama_menu: 'Seblak Kuah'};
    checkoutContext.cart.set('first', {menu: checkoutContext.menus[0], jumlah: 1, toppings: [{topping_id: 7, jumlah: 1}]});
    checkoutContext.cart.set('second', {menu: secondMenu, jumlah: 1, toppings: []});
    checkoutElements.get('orderSpiceLevel').value = '3';
    checkoutElements.get('orderNote').value = 'Kuah dipisah';
    await checkoutContext.handleCheckoutSubmit({currentTarget: checkoutElements.get('checkoutForm'), preventDefault() {}});
    const payload = JSON.parse(requests.find((request) => request.options.method === 'POST').options.body);
    assert.equal(payload.level_pedas, 3);
    assert.equal(payload.catatan_pesanan, 'Kuah dipisah');
    assert.deepEqual(payload.items.map(({level_pedas, catatan}) => ({level_pedas, catatan})), [
        {level_pedas: 3, catatan: 'Kuah dipisah'},
        {level_pedas: 3, catatan: 'Kuah dipisah'},
    ]);
    assert.equal(payload.items.some((item) => Object.hasOwn(item, 'toppings')), false);
});

test('restored checkout keeps the normal button label and does not show an error before retry', () => {
    const harness = createCheckoutHarness();
    const {context, elements} = harness;
    context.pendingCheckout = {
        cashier_id: 'cashier-a',
        key: 'existing-idempotency-key',
        payload: {
            nama_pelanggan: 'Rani',
            metode_pembayaran: 'tunai',
            items: [{kode_menu: 'SEB001', jumlah: 1, toppings: []}],
        },
    };

    const checkoutMessage = context.document.getElementById('checkoutMessage');
    context.renderCart();

    const restoration = view.match(/function restorePendingCheckout\(\)[\s\S]*?\nfunction /)?.[0] || '';
    assert.doesNotMatch(restoration, /belum terkonfirmasi|Coba kirim ulang/);
    assert.equal(checkoutMessage.textContent, '');
    assert.equal(elements.get('checkoutButton').textContent, 'Buat Pesanan');
    assert.equal(elements.get('checkoutButton').disabled, false);
});

test('checkout ignores repeated submit while the first request is still in flight', async () => {
    const harness = createCheckoutHarness();
    const {context, elements, requests, setApiHandler} = harness;
    addMenuToCart(harness);
    elements.get('paymentMethod').value = 'tunai';
    let resolveRequest;
    setApiHandler(() => new Promise((resolve) => { resolveRequest = resolve; }));
    const first = context.handleCheckoutSubmit({currentTarget: elements.get('checkoutForm'), preventDefault() {}});
    assert.equal(elements.get('checkoutButton').disabled, true);
    const second = context.handleCheckoutSubmit({currentTarget: elements.get('checkoutForm'), preventDefault() {}});
    await second;
    assert.equal(requests.filter((request) => request.options.method === 'POST').length, 1);
    resolveRequest({data: {id: 44, status: 'menunggu', total_harga: 12500, metode_pembayaran: 'tunai'}});
    await first;
    const payload = JSON.parse(requests.find((request) => request.options.method === 'POST').options.body);
    assert.equal(payload.metode_pembayaran, 'tunai');
    assert.equal(requests.filter((request) => request.options.method === 'POST').length, 1);
});

test('unknown checkout result preserves data and retry reuses the idempotency key', async () => {
    const harness = createCheckoutHarness();
    const {context, elements, requests, storedValues, setApiHandler} = harness;
    addMenuToCart(harness);

    setApiHandler(async () => {
        const error = new Error('/api/v1/pesanan gagal (HTTP 500): Unknown column \"level_pedas\"');
        error.status = 500;
        throw error;
    });

    const firstEvent = {
        currentTarget: elements.get('checkoutForm'),
        preventDefault() {},
    };
    const firstAttempt = context.handleCheckoutSubmit(firstEvent);
    firstEvent.currentTarget = null;
    await firstAttempt;

    const storedCheckout = JSON.parse(storedValues.get('kasir.pendingCheckout.v1.cashier-a'));
    assert.equal(storedCheckout.key, 'stable-idempotency-key');
    assert.equal(context.pendingCheckout.key, storedCheckout.key);
    assert.equal(elements.get('cartCount').textContent, '1 item');
    assert.equal(elements.get('checkoutMessage').className, 'error');
    assert.match(elements.get('checkoutMessage').textContent, /HTTP 500/);
    assert.match(elements.get('checkoutMessage').textContent, /belum terkonfirmasi/);
    assert.equal(elements.get('checkoutButton').textContent, 'Buat Pesanan');

    setApiHandler(async () => ({data: {id: 43, status: 'menunggu', status_pembayaran: 'menunggu_pembayaran', total_harga: 12500, metode_pembayaran: 'QRIS'}}));

    const retryEvent = {
        currentTarget: elements.get('checkoutForm'),
        preventDefault() {},
    };
    const retry = context.handleCheckoutSubmit(retryEvent);
    retryEvent.currentTarget = null;
    await retry;

    const postRequests = requests.filter((request) => request.options.method === 'POST');
    assert.equal(postRequests.length, 2);
    assert.equal(
        postRequests[0].options.headers['Idempotency-Key'],
        postRequests[1].options.headers['Idempotency-Key'],
    );
    assert.equal(elements.get('checkoutForm').resetCount, 1);
    assert.equal(storedValues.has('kasir.pendingCheckout.v1.cashier-a'), false);
});
