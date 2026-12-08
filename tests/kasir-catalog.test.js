import assert from 'node:assert/strict';
import {readFileSync, readdirSync} from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const view = readFileSync(new URL('../resources/views/kasir.blade.php', import.meta.url), 'utf8');
const start = view.indexOf('async function loadMenu()');
const end = view.indexOf('\nfunction changeCart(', start);
assert.notEqual(start, -1);
assert.notEqual(end, -1);
const loader = view.slice(start, end);

function createCatalogHarness() {
    const elements = new Map();
    const getElement = (id) => {
        if (!elements.has(id)) {
            elements.set(id, {textContent: '', className: '', replaceChildren() {}});
        }

        return elements.get(id);
    };
    const menu = {kode: 'M001', nama_menu: 'Menu tersimpan', kategori: 'Makanan', harga: 10000, stok: 2};
    const context = vm.createContext({
        menus: [],
        toppings: [],
        document: {getElementById: getElement},
        renderCategories() {},
        renderMenus() {},
        api: async (path) => {
            if (path === '/api/v1/menu') {
                return {data: [menu]};
            }

            throw new Error('/api/v1/toppings gagal (HTTP 500): internal error');
        },
    });
    vm.runInContext(loader, context);

    return {context, elements};
}

test('catalog refreshes periodically while the cashier session is active and visible', () => {
    assert.match(view, /window\.setInterval\(\(\)=>\{if\(token&&document\.visibilityState==='visible'\)\{loadMenu\(\);\}\},30000\)/);
});

test('catalog loads from the owner managed menu API without requesting topping data', async () => {
    const {context, elements} = createCatalogHarness();

    await context.loadMenu();

    assert.equal(context.menus.length, 1);
    assert.equal(context.menus[0].nama_menu, 'Menu tersimpan');
    assert.match(elements.get('menuMessage').textContent, /1 menu tersedia/);
});

test('catalog displays and searches the owner managed menu description', () => {
    assert.match(view, /menu\.deskripsi\|\|''/);
    assert.match(view, /menu-description/);
});

test('all menu photos are keyed by code and TOP009 has its matching photo', () => {
    const mapSource = view.match(/const productImages=Object\.freeze\((\{[\s\S]*?\})\);/);
    assert.ok(mapSource);
    const imageMap = vm.runInNewContext(`(${mapSource[1]})`);
    const expectedCodes = [
        ...Array.from({length: 42}, (_, index) => `TOP${String(index + 1).padStart(3, '0')}`),
        ...Array.from({length: 15}, (_, index) => `MIN${String(index + 1).padStart(3, '0')}`),
    ];
    const assetFiles = new Set(readdirSync(new URL('../public/images/menu/catalog/', import.meta.url)));

    assert.equal(Object.keys(imageMap).length, 57);
    for (const code of expectedCodes) {
        assert.equal(imageMap[code], `/images/menu/catalog/${code}.webp`);
        assert.ok(assetFiles.has(`${code}.webp`));
    }
    assert.equal(imageMap.TOP009, '/images/menu/catalog/TOP009.webp');
    assert.ok(assetFiles.has('TOP009.webp'));
});

test('cart drawer updates its open state and accessibility attribute', () => {
    const functionStart = view.indexOf('function setCartDrawer(isOpen)');
    const functionEnd = view.indexOf('\nfunction setScreen', functionStart);
    assert.notEqual(functionStart, -1);
    assert.notEqual(functionEnd, -1);

    const classes = new Set();
    const attributes = new Map();
    const panel = {classList: {toggle: (name, force) => force ? classes.add(name) : classes.delete(name)}};
    const toggle = {setAttribute: (name, value) => attributes.set(name, value)};
    const context = vm.createContext({
        document: {getElementById: (id) => id === 'cartCard' ? panel : toggle},
    });
    vm.runInContext(view.slice(functionStart, functionEnd), context);

    context.setCartDrawer(true);
    assert.equal(classes.has('cart-open'), true);
    assert.equal(attributes.get('aria-expanded'), 'true');

    context.setCartDrawer(false);
    assert.equal(classes.has('cart-open'), false);
    assert.equal(attributes.get('aria-expanded'), 'false');
});

test('checkout layout has an internal cart list and responsive tablet and phone drawer rules', () => {
    assert.match(view, /grid-template-columns:minmax\(175px,195px\) minmax\(0,1fr\) minmax\(410px,470px\)/);
    assert.match(view, /body\.pos-active #cartLines\{flex:1 1 auto;min-height:0;overflow-y:auto/);
    assert.match(view, /body\.pos-active #checkoutForm\{flex:0 0 auto;margin-top:auto/);
    assert.match(view, /@media\(max-width:1050px\)/);
    assert.match(view, /@media\(max-width:700px\)/);
    assert.match(view, /id="toggleCart"[^>]*aria-controls="cartCard"/);
});

test('menu selection asks for quantity without exposing topping controls', () => {
    assert.match(view, /id="itemOptions"[^]*id="decreaseOptionsQuantity"[^]*id="increaseOptionsQuantity"[^]*id="optionsSubtotal"/);
    assert.doesNotMatch(view.slice(view.indexOf('<dialog id="itemOptions"'), view.indexOf('</dialog>', view.indexOf('<dialog id="itemOptions"'))), /topping/i);
    assert.doesNotMatch(view, /itemSettings|openItemSettings|Edit topping/);
    assert.doesNotMatch(view, /Belum ada topping aktif/);
    assert.doesNotMatch(view, /Pelanggan Sudah Membayar/);
    assert.match(view, /id="orderSpiceLevel"/);
    assert.match(view, /<option value="5">5 – Maksimal pedas<\/option>/);
    assert.doesNotMatch(view, /<option value="6">/);
    assert.match(view, /id="orderNote"/);
    assert.match(view, /const selectedToppings=\[\];const key=cartLineKey\(optionsMenu,selectedToppings\)/);
});

test('catalog and cart thumbnails use the same code-mapped photo and category fallback when missing', () => {
    class FakeElement {
        constructor(tagName) {
            this.tagName = tagName;
            this.children = [];
            this.className = '';
            this.attributes = new Map();
            this.textContent = '';
            this.classList = {add: (name) => { this.className += ` ${name}`; }};
        }
        append(...children) { this.children.push(...children); }
        setAttribute(name, value) { this.attributes.set(name, value); }
        replaceChildren(...children) { this.children = [...children]; }
    }
    const context = vm.createContext({
        document: {createElement: (tagName) => new FakeElement(tagName)},
        productImages: {TOP017: '/images/menu/catalog/TOP017.webp'},
    });
    const start = view.indexOf('function productArt(');
    const end = view.indexOf('function renderCategories()', start);
    assert.notEqual(start, -1);
    assert.notEqual(end, -1);
    vm.runInContext(view.slice(start, end), context);

    const menu = {kode: 'TOP017', nama_menu: 'Bakso Daging', kategori: 'bakso'};
    const catalogPhoto = context.productArt(menu);
    const cartPhoto = context.productArt(menu, true);
    assert.equal(catalogPhoto.children[0].src, '/images/menu/catalog/TOP017.webp');
    assert.equal(cartPhoto.children[0].src, catalogPhoto.children[0].src);

    context.productImages.TOP017 = undefined;
    const fallback = context.productArt(menu);
    assert.match(fallback.className, /product-art--fallback/);
    assert.equal(fallback.children[0].textContent, '🍡');
    assert.match(fallback.children[2].textContent, /belum tersedia/);
});

test('Kasir completion control is gated on ready status', () => {
    assert.match(view, /else if\(order\.status==='siap'\)\{const complete/);
    assert.match(view, /JSON\.stringify\(\{status:'selesai'\}\)/);
});

test('checkout asks for confirmation before submitting the saved order', () => {
    const formStart = view.indexOf('function openCheckoutConfirmation()');
    const formEnd = view.indexOf('\nasync function loadToppingAdmin()', formStart);
    assert.notEqual(formStart, -1);
    assert.notEqual(formEnd, -1);

    class FakeElement {
        constructor() {
            this.listeners = new Map();
            this.textContent = '';
            this.value = '';
            this.open = false;
            this.selectedOptions = [{textContent: 'Tunai'}];
        }

        addEventListener(name, callback) { this.listeners.set(name, callback); }
        showModal() { this.open = true; }
        close() { this.open = false; }
    }

    const elements = new Map();
    const getElement = (id) => {
        if (!elements.has(id)) elements.set(id, new FakeElement());
        return elements.get(id);
    };
    getElement('customerName').value = 'Rani';
    getElement('paymentMethod').value = 'tunai';
    getElement('cartTotal').textContent = 'Rp10.000';
    const form = getElement('checkoutForm');
    let submitted = 0;
    const context = vm.createContext({
        cart: new Map([['item', {menu: {nama_menu: 'Menu Lama'}, jumlah: 1, level_pedas: 2, catatan: 'kuah dipisah', toppings: []}]]),
        document: {getElementById: getElement},
        handleCheckoutSubmit: () => { submitted++; },
        pendingCheckout: null,
    });
    vm.runInContext(view.slice(formStart, formEnd), context);

    form.listeners.get('submit')({preventDefault() {}, currentTarget: form});

    assert.equal(getElement('checkoutConfirmation').open, true);
    assert.match(getElement('checkoutConfirmationSummary').textContent, /Menu Lama/);
    assert.equal(submitted, 0);

    getElement('confirmCheckout').listeners.get('click')();

    assert.equal(getElement('checkoutConfirmation').open, false);
    assert.equal(submitted, 1);
});


test('spice and note are checkout-level controls and carried consistently for each legacy API item', () => {
    const renderStart = view.indexOf('function renderCart()');
    const renderEnd = view.indexOf("document.getElementById('menuSearch')", renderStart);
    const renderCart = view.slice(renderStart, renderEnd);
    assert.doesNotMatch(renderCart, /spiceControl|noteControl|level_pedas|catatan/);
    assert.match(view.slice(view.indexOf('<form id="checkoutForm">'), view.indexOf('</form>', view.indexOf('<form id="checkoutForm">'))), /order-settings-grid/);
    assert.match(view, /level_pedas: Number\(document\.getElementById\('orderSpiceLevel'\)\.value \|\| 0\)/);
    assert.match(view, /catatan: document\.getElementById\('orderNote'\)\.value\.trim\(\) \|\| null/);
    assert.match(view, /catatan_pesanan: document\.getElementById\('orderNote'\)\.value\.trim\(\) \|\| null/);
    assert.match(view, /\.order-settings-grid\{display:grid;grid-template-columns:minmax\(0,1fr\) minmax\(0,1\.25fr\);gap:10px\}[^]*@media\(max-width:700px\)\{\.order-settings-grid\{grid-template-columns:minmax\(0,1fr\)\}\}/);
});
