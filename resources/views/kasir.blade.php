<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#8f1d18"><link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}"><title>Kasir · Warung Seblak Ngakak</title><style>
:root{color-scheme:light;--ink:#17221e;--muted:#68756e;--line:#e2e8e3;--paper:#fff;--canvas:#f4f6f2;--green:#176b4b;--green-dark:#104d37;--orange:#f59e0b}*{box-sizing:border-box}body{font-family:Inter,ui-sans-serif,system-ui,sans-serif;background:var(--canvas);color:var(--ink);margin:0}.topbar{background:#102a20;color:white;padding:18px 24px}.topbar-inner{max-width:1280px;margin:auto;display:flex;justify-content:space-between;align-items:center;gap:16px}.brand{font-size:13px;color:#fbd38d;font-weight:700;letter-spacing:.12em;text-transform:uppercase}.topbar h1{font-size:21px;margin:4px 0 0}.wrap{max-width:1280px;margin:24px auto;padding:0 20px 32px}.card{background:var(--paper);border:1px solid var(--line);border-radius:16px;padding:20px;box-shadow:0 5px 20px #14251b0a;margin-bottom:16px}label{display:block;margin:12px 0 5px;font-size:13px;font-weight:600;color:#46534b}input,select{padding:11px 12px;border:1px solid #cbd5ce;border-radius:9px;max-width:100%;background:white;color:var(--ink)}input:focus,select:focus{outline:3px solid #176b4b22;border-color:var(--green)}button{padding:10px 14px;background:var(--green);color:white;border:0;border-radius:9px;cursor:pointer;font-weight:650;transition:background .15s,transform .15s}button:hover{background:var(--green-dark)}button:active{transform:translateY(1px)}button:disabled{opacity:.55;cursor:wait}.button-secondary{background:white;border:1px solid var(--line);color:var(--ink)}.button-secondary:hover{background:#f4f6f2;color:var(--ink)}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:11px 9px;border-bottom:1px solid #edf0ed;vertical-align:top}.hidden{display:none!important}.error{color:#b42318;white-space:pre-wrap}.row{display:flex;gap:12px;align-items:center;flex-wrap:wrap}.split{display:grid;grid-template-columns:minmax(0,1.65fr) minmax(300px,1fr);gap:18px;align-items:start}.menu-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(185px,1fr));gap:12px;margin-top:16px}.menu-description{min-height:1.2em;color:#817068;font-size:12px;line-height:1.45;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.menu-item{display:flex;flex-direction:column;gap:8px;border:1px solid var(--line);border-radius:13px;padding:15px;background:#fff}.menu-item h3{margin:0;font-size:15px}.menu-item p{margin:0;color:var(--muted);font-size:13px}.menu-item .price{font-size:17px;font-weight:750;color:var(--green-dark)}.menu-item button{margin-top:auto}.category-list{display:flex;gap:8px;overflow:auto;padding:2px 0}.category-button{white-space:nowrap;border:1px solid var(--line);background:white;color:var(--ink)}.category-button.active{background:var(--green);color:white;border-color:var(--green)}.cart-line{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;padding:13px 0;border-bottom:1px solid #edf0ed}.quantity{display:flex;align-items:center;gap:8px}.quantity button{padding:4px 9px}.total-line{display:flex;justify-content:space-between;gap:10px;padding:8px 0}.empty-state{padding:34px 12px;text-align:center;color:var(--muted)}.notice{border-radius:10px;padding:11px 13px;margin:10px 0;background:#ecfdf3;color:#12603c;font-size:14px}.nav-tabs{display:flex;flex-direction:column;gap:8px;margin:0;padding:12px;width:auto;border-radius:18px;background:#fffdf8;box-shadow:0 12px 35px #6829160a}.nav-tabs button{text-align:left}.pos-layout{display:grid;grid-template-columns:210px minmax(0,1fr) minmax(330px,390px);align-items:start;gap:16px}.pos-main{min-width:0;grid-column:2;grid-row:1}.pos-main>.card{margin-bottom:16px}.pos-secondary{grid-column:2 / 4;grid-row:1}.pos-layout>#cartCard{grid-column:3;grid-row:1}.pos-sidebar-footer{margin-top:12px;padding-top:12px;border-top:1px solid var(--line)}#cartCard{max-height:calc(100vh - 32px);overflow-y:auto}.status-badge{display:inline-flex;padding:4px 9px;border-radius:999px;background:#fef3c7;color:#854d0e;font-size:12px;font-weight:700}.page-title{font-size:20px;margin:0}.section-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}.search-row{display:grid;grid-template-columns:minmax(0,1fr) 180px;gap:10px;margin-top:16px}.field{width:100%}.login-card{max-width:440px;margin:10vh auto}.muted{color:var(--muted);font-size:13px}@media(max-width:1050px){.pos-layout{grid-template-columns:180px minmax(0,1fr)}#cartCard{grid-column:2;grid-row:2;position:static;max-height:none}.pos-main{grid-column:2;grid-row:1}.pos-secondary{grid-column:2;grid-row:1}.nav-tabs{grid-row:1 / span 2}}@media(max-width:700px){.pos-layout{grid-template-columns:1fr}.nav-tabs{grid-row:auto;flex-direction:row;overflow-x:auto}.nav-tabs button{white-space:nowrap}.pos-main,#cartCard{grid-column:1;grid-row:auto}.pos-secondary{grid-column:1;grid-row:auto}.wrap{padding:0 14px 24px;margin-top:16px}.topbar{padding:15px}.search-row{grid-template-columns:1fr}.login-card{margin:7vh auto}}

</style><style>
:root{--ink:#30231e;--muted:#766861;--line:#f0ddc8;--paper:#fffdf8;--canvas:#fff8ed;--green:#a5231d;--green-dark:#7f1915;--orange:#ed8b24}
body{background:radial-gradient(ellipse at 80% -10%,#f8dfb5 0,transparent 35%),var(--canvas);color:var(--ink)}
.topbar{background:linear-gradient(115deg,#7f1915,#aa2b20 62%,#bd4b20);box-shadow:0 12px 35px #6d1d171c}
.header-logo{display:block;width:clamp(190px,27vw,270px);height:auto;border-radius:14px}
.topbar h1{color:#fff4df;font-size:16px}
.wrap{max-width:1360px}
.card{border-color:#f1dfcb;border-radius:22px;box-shadow:0 12px 35px #6829160a}
.login-card{min-height:min(670px,calc(100vh - 150px));max-width:850px;padding:clamp(24px,5vw,56px);background:linear-gradient(110deg,#401a16dd 0%,#5d2518b8 45%,#5d251866 100%),url('/images/brand/seblak-placeholder.svg') center/cover;color:#fff8ed;align-content:center}
.login-card .page-title{font-size:clamp(26px,4vw,38px);color:#fff8ed;text-align:center}
.login-card>.muted{max-width:520px;margin:10px auto 22px;color:#ffebcf;text-align:center;font-size:15px;line-height:1.7}
.login-logo{display:block;width:min(100%,330px);height:auto;margin:0 auto 20px;border-radius:18px}
.login-card form{width:min(100%,440px);margin:0 auto;padding:22px 24px;border:1px solid #fff8ed88;border-radius:20px;background:#fffaf0e8;color:var(--ink);box-shadow:0 18px 55px #310d0d33;backdrop-filter:blur(12px)}
.login-card label{color:#49332a}
.login-card .error{min-height:1.4em}
.nav-tabs{padding:12px;border:1px solid var(--line);border-radius:18px;background:#fffdf8;width:auto;max-width:100%}
.category-button.active,button{background:#a5231d}
button:hover{background:#7f1915}
.button-secondary:hover{background:#fff2df}
.menu-grid{grid-template-columns:repeat(auto-fill,minmax(min(100%,220px),1fr));gap:16px}
.menu-item{overflow:hidden;border-color:#f0ddc8;border-radius:19px;padding:12px;box-shadow:0 5px 18px #60230f0a;transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease}
.menu-item:hover{transform:translateY(-3px);border-color:#e8b77f;box-shadow:0 14px 28px #60230f15}
.product-art{position:relative;display:flex;min-height:132px;aspect-ratio:16/10;flex-direction:column;align-items:center;justify-content:center;gap:7px;overflow:hidden;border-radius:14px;background:radial-gradient(circle at 78% 20%,#fff4dfaa,transparent 25%),linear-gradient(135deg,#f6dfbd,#f9eee0);color:#6f3326;text-align:center}
.product-art::before,.product-art::after{position:absolute;content:'';border:1px solid #b65b382c;border-radius:50%;width:122px;height:122px}
.product-art::before{left:-48px;bottom:-78px}
.product-art::after{right:-58px;top:-74px;width:155px;height:155px}
.product-art.category-minuman{background:linear-gradient(135deg,#f7e5c5,#f4cba1)}
.product-art.category-kerupuk,.product-art.category-pelengkap{background:linear-gradient(135deg,#f7ebcf,#f1d5a7)}
.product-art.category-sayuran{background:linear-gradient(135deg,#e8edcf,#cfdab2)}
.product-art.category-suki,.product-art.category-bakso,.product-art.category-sosis,.product-art.category-ayam{background:linear-gradient(135deg,#f4ddcf,#e8bba3)}
.product-art.category-mi{background:linear-gradient(135deg,#f5e7c9,#e9d09c)}
.product-art__mark{position:relative;z-index:1;display:grid;width:42px;height:42px;place-items:center;border-radius:15px;background:#a5231d;color:#fff4df;font-size:18px;font-weight:800}
.product-art__category{position:relative;z-index:1;font-size:12px;font-weight:800;text-transform:capitalize;letter-spacing:.04em}
.product-art__note{position:relative;z-index:1;font-size:10px;color:#765b4c}
.menu-item .price{color:#a5231d}
.cart-line{grid-template-columns:64px minmax(0,1fr) auto;align-items:center}
.cart-line .product-art{min-height:58px;aspect-ratio:1;padding:4px}
.cart-line .product-art__mark{width:28px;height:28px;border-radius:10px;font-size:13px}
.cart-line .product-art__category{display:none}
.cart-line .product-art__note{font-size:8px}
#cartCard{position:sticky;top:16px}.pos-layout>.nav-tabs{grid-column:1;grid-row:1}
.total-line:last-of-type{margin-top:6px;border-top:1px solid var(--line);padding-top:16px;font-size:18px}
#cartTotal{font-size:24px;color:#a5231d}
#checkoutButton{min-height:50px;background:linear-gradient(100deg,#a5231d,#c24420);font-size:15px;box-shadow:0 8px 18px #a5231d24}
#checkoutButton:hover{background:#7f1915}
#checkoutButton:disabled{box-shadow:none}
input,select{border-color:#e5cfb7;border-radius:11px}
input:focus,select:focus{outline:3px solid #ed8b2433;border-color:#bd4b20}
.notice{background:#eef7eb;color:#315d30}
.error{border-radius:10px}
.overflow-x-auto{border:1px solid var(--line);border-radius:14px}
@media(max-width:800px){.login-card{min-height:auto;margin:3vh auto}.topbar-inner{align-items:flex-start}.header-logo{width:min(205px,55vw)}#cartCard{position:static}}
@media(max-width:520px){.wrap{padding:0 12px 22px}.card{padding:15px}.login-card{padding:22px 15px}.login-card form{padding:18px}.nav-tabs{width:100%;overflow-x:auto}.cart-line{grid-template-columns:52px minmax(0,1fr) auto;gap:8px}}

/* Checkout stays in view on desktop; only the catalog and cart item list scroll. */
body.pos-active{display:grid;grid-template-rows:auto minmax(0,1fr);height:100vh;height:100dvh;overflow:hidden}
body.pos-active .wrap{height:100%;width:100%;max-width:1440px;min-height:0;margin:0 auto;padding:14px 20px 18px}
body.pos-active #workArea,body.pos-active .pos-layout{height:100%;min-height:0}
body.pos-active .pos-layout{grid-template-columns:minmax(190px,220px) minmax(0,1fr) minmax(350px,410px);gap:16px}
body.pos-active .pos-main{height:100%;min-height:0;overflow-y:auto;overscroll-behavior:contain;padding-right:3px}
body.pos-active .pos-main>#catalogCard{min-height:100%;margin-bottom:0}
body.pos-active #cartCard{position:sticky;top:0;height:100%;max-height:none;min-height:0;margin:0;overflow:hidden;display:flex;flex-direction:column}
body.pos-active #cartCard .section-heading{flex:0 0 auto}
body.pos-active #cartLines{flex:1 1 auto;min-height:0;overflow-y:auto;overscroll-behavior:contain;padding-right:5px}
body.pos-active #cartCard>.total-line{flex:0 0 auto}
body.pos-active #checkoutForm{flex:0 0 auto;margin-top:auto;padding-top:9px}
body.pos-active #checkoutForm label{margin-top:7px}
body.pos-active #checkoutForm .field{min-height:42px}
body.pos-active #checkoutMessage{max-height:2.5em;overflow:auto;margin:5px 0 0}
.cart-toggle,.cart-close{display:none}
@media(max-width:1050px){
 body.pos-active{display:block;height:auto;min-height:100dvh;overflow:auto}
 body.pos-active .wrap{height:auto;min-height:calc(100dvh - 86px);padding:12px 16px 22px}
 body.pos-active .pos-layout{height:auto;min-height:0;grid-template-columns:180px minmax(0,1fr);align-items:stretch}
 body.pos-active .nav-tabs{grid-row:1}
 body.pos-active .pos-main{grid-column:2;grid-row:1;height:min(70dvh,760px);min-height:420px;overflow:auto}
 body.pos-active .pos-secondary{grid-column:2;grid-row:1}
 body.pos-active #cartCard{position:fixed!important;left:50%;right:auto;top:auto;bottom:0;width:min(460px,calc(100vw - 24px));height:min(86dvh,820px);max-height:86dvh;z-index:60;transform:translate(-50%,calc(100% + 20px));visibility:hidden;transition:transform .22s ease,visibility .22s ease;border-radius:24px 24px 0 0;box-shadow:0 -16px 50px #35130e33}
 body.pos-active #cartCard.cart-open{transform:translate(-50%,0);visibility:visible}
 body.pos-active #cartCard #cartLines{flex:1 1 auto;min-height:0;overflow:auto}
 body.pos-active .cart-toggle{display:flex;align-items:center;gap:9px;position:fixed;right:16px;bottom:16px;z-index:50;box-shadow:0 8px 24px #4b160f38}
 body.pos-active .cart-toggle span{display:grid;place-items:center;min-width:24px;height:24px;padding:0 6px;border-radius:999px;background:#fff4df;color:#7f1915;font-size:12px}
 body.pos-active .cart-close{display:inline-flex}
}
@media(max-width:700px){
 body.pos-active .wrap{padding:10px 12px 20px}
 body.pos-active .pos-layout{grid-template-columns:minmax(0,1fr);gap:12px}
 body.pos-active .nav-tabs{grid-column:1;grid-row:1;flex-direction:row;align-items:center;overflow-x:auto;padding:8px}
 body.pos-active .nav-tabs .brand{display:none}
 body.pos-active .nav-tabs button{white-space:nowrap}
 body.pos-active .pos-main,body.pos-active .pos-secondary{grid-column:1;grid-row:2;height:calc(100dvh - 178px);min-height:360px}
 body.pos-active #cartCard{height:min(86dvh,820px);padding:15px}
 body.pos-active .cart-line{grid-template-columns:48px minmax(0,1fr) auto;gap:7px}
 body.pos-active #checkoutButton{width:100%;margin-bottom:env(safe-area-inset-bottom,0px)}
}
@media(min-width:1051px) and (max-height:720px){
 body.pos-active .wrap{padding-top:8px;padding-bottom:10px}
 body.pos-active #cartCard{padding:14px}
 body.pos-active #cartCard .section-heading{margin-bottom:7px}
 body.pos-active .total-line{padding-top:4px;padding-bottom:4px}
 body.pos-active #checkoutForm label{margin-top:4px;margin-bottom:3px}
 body.pos-active #checkoutForm .field{min-height:36px;padding:8px 10px}
 body.pos-active #checkoutButton{min-height:42px}
}
.pos-active{--ink:#e7f1ff;--muted:#a9bdd8;--line:#ffffff26;--paper:#11243be6;--canvas:#071426;--green:#61b7ff;--green-dark:#a5d8ff;--orange:#80c7ff;color:var(--ink);background:radial-gradient(ellipse at 8% 0%,#1769b455,transparent 34%),radial-gradient(ellipse at 95% 22%,#2b8dc944,transparent 30%),linear-gradient(135deg,#071426,#0b1a2f 55%,#102843)}body.pos-active .topbar{background:linear-gradient(105deg,#0b1c32ed,#14395aeb);border-bottom:1px solid #b7ddff25;box-shadow:0 12px 38px #020b18a8;backdrop-filter:blur(18px)}body.pos-active .topbar h1{color:#eaf5ff}body.pos-active .brand{color:#9bd4ff}body.pos-active .card,body.pos-active .nav-tabs{background:linear-gradient(145deg,#142b45d9,#0d1f35e8);border-color:#b7ddff25;box-shadow:0 18px 48px #020b1880,inset 0 1px #ffffff0a;backdrop-filter:blur(18px)}body.pos-active .nav-tabs button,body.pos-active .button-secondary,body.pos-active .category-button{background:#ffffff0a;color:#d8e9ff;border-color:#bddcff2c}body.pos-active .category-button.active,body.pos-active button:not(.button-secondary){background:linear-gradient(115deg,#168de0,#286de2);color:#fff;box-shadow:0 8px 22px #1379d633}body.pos-active button:hover{filter:brightness(1.12)}body.pos-active .menu-item{background:linear-gradient(150deg,#ffffff0d,#ffffff04);border-color:#bddcff24}body.pos-active .menu-item .price,body.pos-active #cartTotal{color:#81caff}body.pos-active .product-art{background:linear-gradient(135deg,#254b70,#16304d);color:#d6edff}body.pos-active .product-art__mark{background:#168de0;color:white}body.pos-active input,body.pos-active select,body.pos-active textarea{background:#091a2c;color:#e7f1ff;border-color:#b7d6f333}body.pos-active input::placeholder,body.pos-active textarea::placeholder{color:#8ca5c2}body.pos-active label{color:#c3d7ee}body.pos-active .status-badge{background:#1d4263;color:#a9dcff}body.pos-active .notice{background:#123d43;color:#b8f2e4}body.pos-active .error{color:#ffb7be}body.pos-active .total-line:last-of-type{border-color:#b7ddff25}body.pos-active .pos-dialog{width:min(540px,calc(100% - 28px));max-height:min(86dvh,760px);overflow:auto;padding:24px;border:1px solid #b7ddff38;border-radius:24px;background:linear-gradient(145deg,#142b45f5,#0a1b30f7);color:#e7f1ff;box-shadow:0 30px 90px #020914b8;backdrop-filter:blur(22px)}body.pos-active .pos-dialog::backdrop{background:#020914b8;backdrop-filter:blur(7px)}.dialog-actions{margin-top:18px}.topping-choices{display:grid;gap:10px;margin-top:18px}.topping-option{display:grid;grid-template-columns:minmax(0,1fr) 90px;align-items:center;gap:12px;padding:13px;border:1px solid #b7ddff25;border-radius:16px;background:#ffffff08}.topping-option__details{display:flex;align-items:center;gap:10px}.topping-option__details input{width:18px;height:18px;accent-color:#39a9ff}.topping-option__name{display:grid;gap:3px}.topping-option__name strong{color:#e8f4ff}.topping-option__name small{color:#9eb6d1}.topping-quantity{width:100%;text-align:center}body.pos-active .cart-line{align-items:start;border-color:#b7ddff20;padding:15px 0}body.pos-active .cart-line__content{min-width:0}body.pos-active .cart-line__title{display:flex;justify-content:space-between;align-items:start;gap:8px}body.pos-active .cart-line__settings{display:grid;gap:4px;margin-top:8px;color:#a9bdd8;font-size:12px;overflow-wrap:anywhere}body.pos-active .cart-line__actions{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:6px;margin-top:9px}body.pos-active .cart-line__actions button{padding:6px 9px;font-size:12px}body.pos-active #cartCard #checkoutForm label{color:#c3d7ee}body.pos-active .muted{color:#a9bdd8}body.pos-active .empty-state{color:#a9bdd8}@media(max-width:1050px){body.pos-active .pos-main{height:min(76dvh,800px)}}
body.pos-active{--ink:#382923;--muted:#817068;--line:#eaded3;--paper:#fffdf9ed;--canvas:#fbf6ef;--green:#b94e3c;--green-dark:#963b30;--orange:#edb895;color:var(--ink);background:radial-gradient(ellipse at 10% 0%,#f6e5d755,transparent 34%),linear-gradient(135deg,#fbf7f1,#f7f0e8 58%,#f1f5f7)}
body.pos-active .topbar{background:linear-gradient(105deg,#7f3028,#a64a3b 62%,#b7634b);border-bottom:1px solid #fff7ef80;box-shadow:0 10px 30px #75433320}
body.pos-active .topbar h1{color:#fff8f0}body.pos-active .brand{color:#f6d8c6}
body.pos-active .card,body.pos-active .nav-tabs{background:#fffdf9e8;border-color:#eaded3;box-shadow:0 14px 34px #58402b0c,inset 0 1px #ffffffc9;backdrop-filter:blur(12px)}
body.pos-active .nav-tabs button,body.pos-active .button-secondary,body.pos-active .category-button{background:#fffaf5;color:#514038;border-color:#e8d8cc;box-shadow:none}
body.pos-active .category-button.active,body.pos-active button:not(.button-secondary){background:linear-gradient(105deg,#b65040,#c96650);color:#fffdf9;box-shadow:0 6px 16px #a74e3b24}
body.pos-active button:hover{filter:brightness(1.04)}body.pos-active .button-secondary:hover,body.pos-active .category-button:hover{background:#f9ede5;color:#573d33}
body.pos-active .menu-item{background:#ffffffd9;border-color:#eee0d5;box-shadow:0 7px 20px #61472c0d}
body.pos-active .menu-item .price,body.pos-active #cartTotal{color:#a74838}
body.pos-active input,body.pos-active select,body.pos-active textarea{background:#fffefa;color:#382923;border-color:#e6d8cd}
body.pos-active input::placeholder,body.pos-active textarea::placeholder{color:#9c8b81}body.pos-active label{color:#59483f}
body.pos-active .status-badge{background:#edf5f8;color:#4b788d}body.pos-active .notice{background:#eaf5ee;color:#315e43}body.pos-active .error{color:#a83531}
body.pos-active .total-line:last-of-type{border-color:#eaded3}
body.pos-active .pos-layout{grid-template-columns:minmax(175px,195px) minmax(0,1fr) minmax(410px,470px);gap:16px}
body.pos-active .pos-dialog{width:min(560px,calc(100% - 28px));max-height:min(88dvh,780px);overflow:auto;padding:25px;border:1px solid #ead9cd;border-radius:24px;background:#fffdf9f5;color:#382923;box-shadow:0 28px 80px #4b322326;backdrop-filter:blur(14px)}
body.pos-active .pos-dialog::backdrop{background:#46342c48;backdrop-filter:blur(4px)}
body.pos-active .product-art{background:linear-gradient(140deg,#f8eadf,#eef4f7);color:#674c3f}
body.pos-active .product-art img{width:100%;height:100%;object-fit:cover;border-radius:inherit}
body.pos-active .product-art--fallback{display:flex;align-items:center;justify-content:center;gap:7px;border:1px solid #ffffffa8;background:linear-gradient(145deg,#f7ece2,#edf4f6);color:#73594d}
body.pos-active .product-art__symbol{position:relative;z-index:1;font-size:clamp(30px,4vw,46px);line-height:1}
body.pos-active .product-art__category{position:relative;z-index:1;color:#66483c;font-weight:750;text-transform:capitalize}
body.pos-active .product-art__note{position:relative;z-index:1;color:#887469;font-size:10px}
body.pos-active .cart-line .product-art__symbol{font-size:28px}
body.pos-active .cart-line .product-art__category,body.pos-active .cart-line .product-art__note{display:none}
body.pos-active .cart-line{grid-template-columns:68px minmax(0,1fr);align-items:start;gap:12px;padding:15px 2px;border-color:#eee2d8}
body.pos-active .cart-line .product-art{width:68px;height:68px;min-height:68px;aspect-ratio:1;border-radius:14px;overflow:hidden}
body.pos-active .cart-line__content{min-width:0}body.pos-active .cart-line__title{display:flex;justify-content:space-between;align-items:start;gap:8px}
body.pos-active .cart-line__details{display:grid;gap:7px;margin-top:8px;color:#75645a;font-size:12px;overflow-wrap:anywhere}
body.pos-active .cart-detail-row{display:flex;justify-content:space-between;align-items:flex-start;gap:12px}
body.pos-active .cart-detail-label{color:#9a877c;flex:0 0 82px}body.pos-active .cart-detail-value{text-align:right;color:#514038}
body.pos-active .cart-line__actions{display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:7px;margin-top:11px}
body.pos-active .cart-line__actions button{padding:6px 10px;font-size:12px}
.quantity-preview{width:100%;height:174px;margin:12px 0 16px;overflow:hidden;border-radius:18px}
.quantity-preview .product-art{width:100%;height:100%;min-height:174px;aspect-ratio:auto;border-radius:inherit}
.quantity-preview .product-art__category,.quantity-preview .product-art__note{display:none}
.quantity-price{display:flex;justify-content:space-between;gap:14px;padding:10px 0;color:#75645a}
.quantity-picker{display:flex;align-items:center;justify-content:center;gap:18px;padding:8px 0}
.quantity-picker output{min-width:42px;text-align:center;font-size:22px;font-weight:800;color:#392923}
body.pos-active .quantity-step{width:42px;height:42px;padding:0;border-radius:14px;font-size:22px}
.quantity-subtotal{margin-top:8px;border-top:1px solid #eee2d8;font-size:16px}
.quantity-subtotal strong{color:#a74838;font-size:20px}
.topping-choices{display:grid;gap:9px;margin-top:12px}
.topping-option{display:grid;grid-template-columns:minmax(0,1fr) 76px;align-items:center;gap:12px;padding:12px;border:1px solid #eee2d8;border-radius:15px;background:#fffaf6}
.topping-option__details{display:flex;align-items:center;gap:10px}.topping-option__details input{width:18px;height:18px;accent-color:#bd5b48}
.topping-option__name{display:grid;gap:3px}.topping-option__name strong{color:#45332c}.topping-option__name small{color:#8d7b70}
.topping-quantity{width:100%;text-align:center}.settings-section-title{margin:14px 0 8px;font-size:14px;color:#574138}
body.pos-active .cart-line__actions .quantity{gap:5px}
body.pos-active .cart-line{margin-bottom:8px;padding:11px 2px;border:1px solid #eee2d8;border-radius:16px;background:#fffaf5}
body.pos-active .cart-line__title{align-items:center}
body.pos-active .cart-line__title strong{font-size:14px;line-height:1.25}
body.pos-active .cart-line__details{grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:6px 12px;margin-top:7px;font-size:11px}
body.pos-active .cart-detail-row{display:grid;grid-template-columns:1fr;gap:2px;min-width:0}
body.pos-active .cart-detail-label{flex:auto;font-size:10px}
body.pos-active .cart-detail-value{text-align:left;font-size:11px}
body.pos-active .cart-detail-row:last-child{grid-column:1/-1;display:flex;flex-direction:row;justify-content:space-between;align-items:center;border-top:1px solid #eee2d8;padding-top:5px}
body.pos-active .cart-inline-control{display:grid;gap:3px;min-width:0}
body.pos-active .cart-inline-control label{margin:0;color:#90776a;font-size:10px;font-weight:700}
body.pos-active .cart-inline-control select,body.pos-active .cart-inline-control textarea{width:100%;min-height:34px;padding:6px 8px;border:1px solid #eadbd0;border-radius:9px;background:#fffefa;color:#514038;font:inherit;font-size:11px}
body.pos-active .cart-inline-control textarea{min-height:38px;max-height:58px;resize:vertical}
body.pos-active .cart-spice-hint{grid-column:1/-1;color:#9a877c;font-size:9px}
body.pos-active .payment-note{margin:5px 0 0;color:#8c6b54;font-size:11px;line-height:1.4}
body.pos-active .payment-note.qris{padding:7px 9px;border:1px solid #f1d8b5;border-radius:10px;background:#fff5e6;color:#79532c}
body.pos-active .checkout-success-dialog{width:min(440px,calc(100% - 28px));padding:26px;border:1px solid #ecd7c7;border-radius:24px;background:#fffdf9;color:#382923;box-shadow:0 28px 80px #4b322326}
body.pos-active .checkout-success-dialog::backdrop{background:#46342c55;backdrop-filter:blur(4px)}
body.pos-active .checkout-success-icon{display:grid;width:52px;height:52px;place-items:center;margin-bottom:14px;border-radius:18px;background:#eaf5ee;color:#36744d;font-size:26px;font-weight:900}
body.pos-active .checkout-success-title{margin:0;color:#8f3d31;font-size:22px;font-weight:850}
body.pos-active .checkout-success-summary{display:grid;gap:8px;margin:18px 0;color:#6d5b51}
body.pos-active .checkout-success-row{display:flex;justify-content:space-between;gap:15px;padding-bottom:7px;border-bottom:1px solid #f0e5dc}
body.pos-active .checkout-success-row strong{text-align:right;color:#3e3029}
body.pos-active .checkout-success-total{font-size:18px;color:#a74838}
body.pos-active .checkout-success-dialog .qris-unverified{padding:10px 12px;border-radius:12px;background:#fff4e3;color:#79532c;font-size:12px;line-height:1.5}
body.pos-active #cartCard #checkoutForm label{color:#59483f}
.order-settings-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.25fr);gap:10px}.order-settings-grid textarea{resize:vertical;min-height:42px;padding-top:10px}@media(max-width:700px){.order-settings-grid{grid-template-columns:minmax(0,1fr)}}
body.pos-active .muted{color:#817068}body.pos-active .empty-state{color:#817068}
body.pos-active .pos-main,body.pos-active #cartLines{scrollbar-color:#d6c3b5 transparent;scrollbar-width:thin}
body.pos-active .pos-main::-webkit-scrollbar,body.pos-active #cartLines::-webkit-scrollbar{width:7px;height:7px}
body.pos-active .pos-main::-webkit-scrollbar-thumb,body.pos-active #cartLines::-webkit-scrollbar-thumb{background:#d6c3b5;border:2px solid transparent;border-radius:99px;background-clip:padding-box}
@media(max-width:1160px){body.pos-active .pos-layout{grid-template-columns:165px minmax(0,1fr) minmax(365px,410px);gap:12px}}
@media(max-width:1050px){body.pos-active .pos-layout{grid-template-columns:180px minmax(0,1fr)}body.pos-active .pos-main{height:min(76dvh,800px)}}
@media(max-width:700px){body.pos-active .pos-layout{grid-template-columns:minmax(0,1fr)}}
body:not(.pos-active){display:flex;min-height:100vh;flex-direction:column;background:radial-gradient(ellipse at 12% 8%,#f6dfce 0,transparent 32%),radial-gradient(ellipse at 90% 88%,#eaf1f5 0,transparent 29%),#fbf6ef}
body:not(.pos-active) .topbar{padding:18px 24px;background:#fffaf4ad;color:#3e3029;box-shadow:none;border-bottom:1px solid #ebdfd5;backdrop-filter:blur(14px)}
body:not(.pos-active) .topbar-inner{max-width:1220px;justify-content:flex-start}
body:not(.pos-active) .header-service{display:flex;align-items:center;gap:20px}
body:not(.pos-active) .header-logo{width:clamp(116px,15vw,166px);height:auto;border-radius:0}
.header-divider{height:42px;border-left:1px solid #e6d5c9}
.header-kicker,.login-eyebrow,.form-eyebrow{margin:0;color:#a45a47;font-size:10px;font-weight:800;letter-spacing:.18em;text-transform:uppercase}
body:not(.pos-active) .topbar h1{margin:2px 0 0;color:#392923;font-size:19px;font-weight:850}
.header-description{margin:2px 0 0;color:#837168;font-size:12px}
body:not(.pos-active) .wrap{display:flex;width:100%;max-width:1220px;min-height:0;flex:1;align-items:center;justify-content:center;margin:0 auto;padding:28px 20px 42px}
body:not(.pos-active) .login-card{display:grid;width:100%;max-width:1080px;min-height:0;grid-template-columns:minmax(0,1.05fr) minmax(360px,.95fr);overflow:hidden;padding:0;border:1px solid #f0dfd2;border-radius:30px;background:#fffdf9e8;box-shadow:0 28px 75px #69473314;backdrop-filter:blur(14px)}
body:not(.pos-active) .login-story{position:relative;display:flex;min-height:500px;flex-direction:column;align-items:flex-start;justify-content:center;overflow:hidden;padding:clamp(28px,5vw,58px);background:linear-gradient(145deg,#fff0df,#f8e1cf 62%,#f8e8dd)}
body:not(.pos-active) .login-story::after{position:absolute;right:-80px;bottom:-145px;width:310px;height:310px;border:1px solid #c36b4c24;border-radius:50%;content:''}
body:not(.pos-active) .login-logo{width:min(100%,230px);margin:0 0 34px;border-radius:0}
body:not(.pos-active) .login-story .login-eyebrow{position:relative;z-index:1;margin-bottom:10px}
body:not(.pos-active) .login-story .page-title{position:relative;z-index:1;max-width:450px;color:#472f27;font-size:clamp(27px,3.5vw,40px);line-height:1.12;text-align:left}
body:not(.pos-active) .login-story>.muted{position:relative;z-index:1;max-width:390px;margin:13px 0 0;color:#81685c;font-size:14px;line-height:1.7}
.login-bowl{position:relative;z-index:1;width:min(82%,330px);margin:28px auto 0;filter:drop-shadow(0 12px 12px #70422b1a)}
.login-form-panel{display:flex;flex-direction:column;justify-content:center;padding:clamp(26px,5vw,58px)}
.form-title{margin:7px 0 0;color:#392923;font-size:clamp(23px,2.7vw,30px);font-weight:850;letter-spacing:-.04em}
.form-description{margin:7px 0 0;color:#827168;font-size:13px;line-height:1.65}
body:not(.pos-active) .login-card form{width:100%;margin:25px 0 0;padding:0;border:0;border-radius:0;background:transparent;box-shadow:none;backdrop-filter:none}
body:not(.pos-active) .login-form-panel label{margin:0 0 7px;color:#59463e;font-size:13px;font-weight:700}
body:not(.pos-active) .login-form-panel .field{min-height:48px;border-color:#e8d8cc;border-radius:12px;background:#fffefa;color:#382923}
.password-field{position:relative}
.password-field .field{padding-right:104px}
.password-toggle{position:absolute;top:5px;right:5px;min-height:38px;padding:8px 11px;border-radius:9px;color:#8c5142;font-size:11px}
body:not(.pos-active) #loginButton{width:100%;min-height:49px;margin-top:14px;background:linear-gradient(105deg,#b65040,#c96650);box-shadow:0 8px 18px #a74e3b25}
body:not(.pos-active) #loginButton:hover{background:#a84637}
body:not(.pos-active) .login-form-panel .error{min-height:1.4em;margin:10px 0 0;font-size:13px}
.form-footnote{margin:26px 0 0;padding-top:17px;border-top:1px solid #f0e5dc;color:#96847a;font-size:11px;line-height:1.6}
body.pos-active .header-service{display:flex;align-items:center;gap:14px}body.pos-active .header-logo{width:clamp(140px,17vw,190px);height:auto;border-radius:0}body.pos-active .header-divider{height:42px;border-color:#ffffff44}body.pos-active .header-kicker{color:#f5d8c7}body.pos-active .header-description{color:#f2ddd1}body.pos-active .topbar h1{font-size:18px}
@media(max-width:760px){body:not(.pos-active) .topbar{padding:14px 16px}body:not(.pos-active) .topbar-inner{align-items:center}body:not(.pos-active) .login-card{grid-template-columns:minmax(0,1fr)}body:not(.pos-active) .login-story{min-height:0;padding:25px 24px 18px}body:not(.pos-active) .login-logo{width:150px;margin-bottom:22px}body:not(.pos-active) .login-story .page-title{font-size:28px}.login-story>.muted{max-width:550px!important}.login-bowl{width:170px;margin:8px auto -12px}.login-form-panel{padding:27px 24px 30px}}
@media(max-width:430px){body:not(.pos-active) .header-divider,body:not(.pos-active) .header-description{display:none}body:not(.pos-active) .header-logo{width:108px}body:not(.pos-active) .login-story{padding:22px 19px 14px}body:not(.pos-active) .login-form-panel{padding:24px 19px}.login-bowl{width:140px}}
/* Checkout palette: warm ivory, cream, and terracotta. */
body.pos-active{--ink:#382a24;--muted:#86766b;--line:#eadfd4;--paper:#fffaf4ed;--canvas:#f5eee5;--green:#a84f38;--green-dark:#803725;--orange:#c87b4b;color:var(--ink);background:radial-gradient(ellipse at 8% 0%,#fff8e8 0%,transparent 38%),radial-gradient(ellipse at 95% 22%,#e9b99b44,transparent 32%),linear-gradient(135deg,#f7f1e8,#eee1d2 58%,#f9f4eb)}
body.pos-active .topbar{background:linear-gradient(105deg,#6e3428ed,#a84f38eb);border-bottom:1px solid #fff4df66;box-shadow:0 12px 38px #57302020;backdrop-filter:blur(18px)}
body.pos-active .topbar h1{color:#fffaf4}body.pos-active .brand{color:#f6d6a5}
body.pos-active .card,body.pos-active .nav-tabs{background:linear-gradient(145deg,#fffdf8f2,#fff8efee);border-color:#ead9c8;box-shadow:0 18px 48px #603a2412,inset 0 1px #ffffffaa;backdrop-filter:blur(18px)}
body.pos-active .nav-tabs button,body.pos-active .button-secondary,body.pos-active .category-button{background:#fffaf4;color:#594239;border-color:#ead9c8}
body.pos-active .category-button.active,body.pos-active button:not(.button-secondary){background:linear-gradient(115deg,#b65b40,#8f3d2e);color:#fffaf4;box-shadow:0 8px 22px #8f3d2e22}
body.pos-active button:hover{filter:brightness(1.06)}body.pos-active .menu-item{background:linear-gradient(150deg,#fffdf9,#fff7ed);border-color:#ead9c8}
body.pos-active .menu-item .price,body.pos-active #cartTotal{color:#963f2f}
body.pos-active .product-art{background:linear-gradient(135deg,#f0ddc8,#e8c8ae);color:#714332}
body.pos-active .product-art__mark{background:#a84f38;color:#fffaf4}
body.pos-active input,body.pos-active select,body.pos-active textarea{background:#fffdf9;color:#382a24;border-color:#dfcbbb}
body.pos-active input::placeholder,body.pos-active textarea::placeholder{color:#9a887b}body.pos-active label{color:#684e40}
body.pos-active .status-badge{background:#f5e6d7;color:#82422f}body.pos-active .notice{background:#edf4e8;color:#3d633b}body.pos-active .error{color:#a43124}
body.pos-active .total-line:last-of-type{border-color:#ead9c8}
body.pos-active .pos-dialog{background:linear-gradient(145deg,#fffdf8f7,#f7ecdf);color:#382a24;border-color:#e4cdbb;box-shadow:0 30px 90px #44261933}
body.pos-active .pos-dialog::backdrop{background:#382a2477}
body.pos-active .cart-item-card{background:#fffdf8;border:1px solid #eddfd1;border-radius:15px;padding:10px;margin:8px 0;box-shadow:0 6px 18px #603a240b}
body.pos-active .cart-detail-label,body.pos-active .cart-spice-hint{color:#88756a}
body.pos-active .payment-note{color:#746257}
body.pos-active .payment-note.qris,body.pos-active .qris-unverified{background:#fff2d8;color:#805b20;border:1px solid #eed6a6;border-radius:10px;padding:9px 11px}
body.pos-active .checkout-success-dialog{border-color:#e8cfb9;background:linear-gradient(145deg,#fffdf8,#f7ecdf);color:#382a24}
body.pos-active .checkout-success-icon{background:#edf4e8;color:#477747}
body.pos-active .checkout-success-total{color:#963f2f}
/* Modal konfirmasi keluar */
.logout-dialog{position:fixed;inset:0;width:min(460px,calc(100vw - 28px));max-width:460px;max-height:calc(100vh - 28px);margin:auto;padding:0;border:1px solid #efd9c6;border-radius:26px;background:linear-gradient(160deg,#fffdf8,#fff6ec);color:#38251f;box-shadow:0 34px 90px #38140c3d,0 3px 10px #38140c14;overflow:auto}
.logout-dialog::backdrop{position:fixed;inset:0;background:rgba(24,12,8,.48);backdrop-filter:blur(5px);-webkit-backdrop-filter:blur(5px)}
.logout-dialog__body{display:grid;justify-items:center;gap:8px;padding:32px 30px 28px;text-align:center}
.logout-dialog__icon{display:grid;place-items:center;width:58px;height:58px;margin-bottom:6px;border-radius:50%;background:#fbeae4;color:#a5231d;box-shadow:inset 0 0 0 1px #f3d4c8}
.logout-dialog__title{margin:0;font-size:21px;font-weight:800;letter-spacing:-.01em}
.logout-dialog__text{margin:0;color:#7a6358;font-size:14px;line-height:1.6}
.logout-dialog__actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;width:100%;margin-top:18px}
#logoutConfirmation .logout-dialog__cancel,#logoutConfirmation .logout-dialog__confirm{min-height:46px;border-radius:13px;font:inherit;font-weight:750;cursor:pointer;transition:transform .15s,box-shadow .15s,background .15s}
#logoutConfirmation .logout-dialog__cancel{border:1px solid #ecd7c4;background:#fff;color:#5b4338}
#logoutConfirmation .logout-dialog__cancel:hover{background:#fff4e8;color:#4a332a}
#logoutConfirmation .logout-dialog__confirm{border:0;background:linear-gradient(115deg,#b42318,#8f1d18);color:#fff;box-shadow:0 8px 20px #a5231d33}
#logoutConfirmation .logout-dialog__confirm:hover{background:linear-gradient(115deg,#9f1d14,#741511)}
#logoutConfirmation .logout-dialog__cancel:focus-visible,#logoutConfirmation .logout-dialog__confirm:focus-visible{outline:3px solid #a5231d40;outline-offset:2px}
@media(max-width:420px){.logout-dialog__body{padding:26px 20px 22px}.logout-dialog__actions{grid-template-columns:1fr}.logout-dialog__title{font-size:19px}}
</style></head><body>
<header class="topbar"><div class="topbar-inner"><div class="header-service"><img class="header-logo" src="{{ asset('images/brand/warung-seblak-ngakak.svg') }}" alt="Warung Seblak Ngakak"><span class="header-divider" aria-hidden="true"></span><div><p class="header-kicker">Layanan pelanggan</p><h1>Kasir POS</h1><p class="header-description">Pesanan hangat, pelayanan cepat.</p></div></div><div id="staffLabel" class="muted" style="color:inherit"></div></div></header>
<main class="wrap">
<section class="card login-card" id="loginCard"><div class="login-story"><img class="login-logo" src="{{ asset('images/brand/warung-seblak-ngakak.svg') }}" alt="Warung Seblak Ngakak"><p class="login-eyebrow">KASIR · LAYANAN PELANGGAN</p><h2 class="page-title">Hitung cepat, catat tepat, antrean beres!</h2><p class="muted">Satu klik, struk jadi, pelanggan pulang senang.</p><svg class="login-bowl" viewBox="0 0 300 190" aria-hidden="true"><path d="M50 112h200l-20 47c-7 17-23 26-44 26h-72c-21 0-37-9-44-26z" fill="#bd5b48"/><path d="M37 106c0-9 8-16 18-16h190c10 0 18 7 18 16s-8 16-18 16H55c-10 0-18-7-18-16Z" fill="#f4c9a8"/><path d="M78 98c-8-13 10-16 4-29m43 29c-8-13 10-16 4-29m45 29c-8-13 10-16 4-29" fill="none" stroke="#cc7957" stroke-linecap="round" stroke-width="7"/><circle cx="95" cy="106" r="6" fill="#6b8b5e"/><circle cx="152" cy="104" r="6" fill="#e7a43e"/><circle cx="205" cy="107" r="6" fill="#6b8b5e"/><path d="M66 163h168" stroke="#8f493c" stroke-linecap="round" stroke-width="8"/></svg></div><div class="login-form-panel"><p class="form-eyebrow">Selamat datang kembali</p><h2 class="form-title">Masuk ke akun Kasir</h2><p class="form-description">Gunakan akun Kasir yang terdaftar untuk mulai melayani.</p><form id="loginForm"><label for="email">Email</label><input class="field" id="email" name="email" type="email" required autocomplete="username"><label for="password">Kata sandi</label><div class="password-field"><input class="field" id="password" name="password" type="password" required autocomplete="current-password"><button id="togglePassword" class="password-toggle button-secondary" type="button" aria-pressed="false">Tampilkan</button></div><button id="loginButton" type="submit">Masuk</button><p id="loginMessage" class="error" role="alert"></p></form><p class="form-footnote">Akses ini khusus untuk petugas Kasir yang terdaftar.</p></div></section>
<div id="workArea" class="hidden">
<div class="pos-layout">
<nav class="nav-tabs" aria-label="Navigasi kasir"><p class="brand" style="margin:4px 10px 8px">Menu layanan</p><button class="category-button active" id="catalogTab" type="button">Katalog menu</button><button class="category-button" id="historyTab" type="button">Riwayat pesanan</button><div class="pos-sidebar-footer"><button class="button-secondary" id="logout" type="button">Keluar</button></div></nav>
<div class="pos-main">
<section class="card" id="catalogCard"><div class="section-heading"><div><h2 class="page-title">Katalog menu</h2><p class="muted">Harga dan stok diambil langsung dari layanan menu.</p></div><button class="button-secondary" id="reloadMenu" type="button">Muat ulang</button></div>
<div id="menuMessage" class="muted" role="status">Memuat menu…</div><div id="categoryList" class="category-list" aria-label="Filter kategori"></div>
<div class="search-row"><input class="field" id="menuSearch" type="search" placeholder="Cari nama menu atau kode…" aria-label="Cari menu"><select id="sortMenu" aria-label="Urutkan menu"><option value="name">Nama menu</option><option value="price-asc">Harga terendah</option><option value="price-desc">Harga tertinggi</option></select></div>
<div id="menuGrid" class="menu-grid"></div><div id="menuEmpty" class="empty-state hidden">Menu tidak ditemukan pada kategori atau pencarian ini.</div>
</section>
</div>
<section class="card" id="cartCard"><div class="section-heading"><div><h2 class="page-title">Keranjang</h2><p class="muted">Periksa pesanan sebelum checkout.</p></div><div class="row"><span id="cartCount" class="status-badge">0 item</span><button class="button-secondary cart-close" id="closeCart" type="button" aria-label="Tutup keranjang">Tutup</button></div></div>
<div id="cartLines"><div class="empty-state">Keranjang masih kosong.</div></div><div class="total-line"><span>Subtotal</span><strong id="cartSubtotal">Rp0</strong></div><div class="total-line"><span>Total</span><strong id="cartTotal">Rp0</strong></div>
<form id="checkoutForm"><label for="customerName">Nama pelanggan</label><input class="field" id="customerName" name="nama_pelanggan" required maxlength="255" autocomplete="name"><div class="order-settings-grid"><div><label for="orderSpiceLevel">Level pedas</label><select class="field" id="orderSpiceLevel" name="level_pedas"><option value="0">0 – Tidak pedas</option><option value="1">1 – Sedikit pedas</option><option value="2">2 – Sedang</option><option value="3">3 – Pedas</option><option value="4">4 – Extra pedas</option><option value="5">5 – Maksimal pedas</option></select></div><div><label for="orderNote">Catatan pelanggan</label><textarea class="field" id="orderNote" name="catatan_pesanan" maxlength="1000" rows="2" placeholder="Tulis catatan pesanan…"></textarea></div></div><label for="paymentMethod">Metode pembayaran</label><select class="field" id="paymentMethod" name="metode_pembayaran"><option value="tunai">Tunai</option><option value="QRIS">QRIS</option></select><p id="paymentNote" class="payment-note" aria-live="polite">Pembayaran tunai dicatat bersama pesanan.</p><section id="qrisInstructions" class="payment-note qris hidden" aria-live="polite"><strong>Pembayaran QRIS</strong><p>Bayar sesuai total pesanan melalui QRIS resmi merchant. Pesanan menunggu verifikasi admin sebelum diteruskan ke Dapur.</p>@if (filled(config('qris.merchant_name')))<p>Merchant: {{ config('qris.merchant_name') }}</p>@endif @if (filled(config('qris.image_path')))<img src="{{ asset(config('qris.image_path')) }}" alt="QRIS resmi merchant" style="display:block;max-width:220px;max-height:220px;margin-top:8px">@else<p>Gambar QRIS resmi belum dikonfigurasi. Jangan lakukan pembayaran sebelum merchant memasang gambar QRIS resminya.</p>@endif</section><button id="checkoutButton" type="submit" class="field" style="margin-top:12px">Buat Pesanan</button><p id="checkoutMessage" class="error" role="alert"></p></form>
</section>
<div class="pos-main pos-secondary">
<section class="card hidden" id="ordersCard"><div class="section-heading"><div><h2 class="page-title">Riwayat pesanan</h2><p class="muted">Daftar terbaru dari layanan Pesanan.</p></div><button id="reload" type="button">Muat ulang</button></div><p id="message" class="error" role="alert"></p><div class="row" style="margin:6px 0 14px"><input class="field" id="orderSearch" type="search" placeholder="Cari nomor, pelanggan, atau menu..." aria-label="Cari riwayat pesanan" autocomplete="off" style="flex:1;min-width:0"><button class="button-secondary hidden" id="clearOrderSearch" type="button" aria-label="Hapus kata kunci pencarian" title="Hapus pencarian" style="padding:8px 12px;line-height:1">×</button></div><div class="overflow-x-auto"><table><thead><tr><th>Nomor / Waktu</th><th>Pelanggan</th><th>Rincian item</th><th>Status</th><th>Ubah status</th></tr></thead><tbody id="orders"><tr><td colspan="5" class="muted">Memuat riwayat…</td></tr></tbody></table></div><div id="ordersEmpty" class="empty-state hidden">Belum ada pesanan.</div><div id="ordersSearchEmpty" class="empty-state hidden">Tidak ada pesanan yang cocok dengan pencarian.</div></section>
<section class="card hidden" id="toppingsCard"><h2 class="page-title">Kelola topping</h2><p class="muted">Harga topping ditentukan pemilik dan disimpan sebagai snapshot saat checkout.</p><form id="toppingForm" class="row"><input id="toppingName" required maxlength="255" placeholder="Nama topping"><input id="toppingPrice" required type="number" min="0" step="500" placeholder="Harga"><label><input id="toppingActive" type="checkbox" checked> Aktif</label><label><input id="toppingHasStock" type="checkbox"> Gunakan stok</label><input id="toppingStock" type="number" min="0" placeholder="Stok"><button>Simpan topping</button></form><div id="toppingAdminList"></div><p id="toppingAdminMessage" class="muted" role="status"></p></section>
</div>
</div>
<button class="cart-toggle" id="toggleCart" type="button" aria-controls="cartCard" aria-expanded="false">Keranjang <span id="cartToggleCount">0</span></button>
<dialog id="checkoutConfirmation" aria-labelledby="checkoutConfirmationTitle" style="max-width:560px;width:calc(100% - 28px);border:1px solid var(--line);border-radius:18px;padding:22px"><h2 id="checkoutConfirmationTitle" class="page-title">Konfirmasi pesanan</h2><p id="checkoutConfirmationSummary" class="muted"></p><div class="row" style="margin-top:16px"><button id="confirmCheckout" type="button">Konfirmasi dan buat pesanan</button><button id="cancelCheckout" class="button-secondary" type="button">Periksa kembali</button></div></dialog>
<dialog id="checkoutSuccess" class="checkout-success-dialog" aria-labelledby="checkoutSuccessTitle"><div class="checkout-success-icon" aria-hidden="true">✓</div><h2 id="checkoutSuccessTitle" class="checkout-success-title">Pesanan berhasil dibuat!</h2><p class="muted">Informasi pesanan dan pembayaran.</p><div class="checkout-success-summary"><div class="checkout-success-row"><span>Nomor pesanan</span><strong id="successOrderNumber">—</strong></div><div class="checkout-success-row"><span>Status pesanan</span><strong id="successOrderStatus">—</strong></div><div class="checkout-success-row"><span>Metode pembayaran</span><strong id="successPaymentMethod">—</strong></div><div class="checkout-success-row"><span>Status pembayaran</span><strong id="successPaymentStatus">—</strong></div><div class="checkout-success-row"><span>Total</span><strong id="successOrderTotal" class="checkout-success-total">—</strong></div></div><p id="successQrisNotice" class="qris-unverified hidden">Status awal: Menunggu Pembayaran. Setelah pelanggan membayar ke QRIS resmi, ajukan verifikasi kepada Pemilik. Pesanan diteruskan ke Dapur hanya setelah pembayaran dinyatakan berhasil.</p><button id="requestQrisReview" type="button" class="field hidden">Ajukan Verifikasi Pembayaran</button><p id="qrisReviewMessage" class="muted hidden" role="status"></p><button id="closeCheckoutSuccess" type="button" class="field">Selesai</button></dialog>
<dialog id="itemOptions" class="pos-dialog"><form id="itemOptionsForm"><h2 class="page-title">Tambah menu</h2><p id="optionsMenuLabel" class="muted"></p><div id="optionsMenuArt" class="quantity-preview"></div><div class="quantity-price"><span>Harga satuan</span><strong id="optionsUnitPrice"></strong></div><div class="quantity-picker"><button id="decreaseOptionsQuantity" class="button-secondary quantity-step" type="button" aria-label="Kurangi jumlah">−</button><output id="optionsQuantity" aria-live="polite">1</output><button id="increaseOptionsQuantity" class="button-secondary quantity-step" type="button" aria-label="Tambah jumlah">+</button></div><div class="quantity-price quantity-subtotal"><span>Subtotal</span><strong id="optionsSubtotal"></strong></div><div class="row dialog-actions"><button id="addConfiguredItem" type="submit">Tambahkan ke Keranjang</button><button class="button-secondary" type="button" id="cancelOptions">Batal</button></div></form></dialog>

<dialog id="logoutConfirmation" class="logout-dialog" role="dialog" aria-modal="true" aria-labelledby="logoutConfirmationTitle">
    <div class="logout-dialog__body">
        <span class="logout-dialog__icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg></span>
        <h2 id="logoutConfirmationTitle" class="logout-dialog__title">Konfirmasi keluar</h2>
        <p class="logout-dialog__text">Yakin ingin keluar dari akun?</p>
        <div class="logout-dialog__actions">
            <button id="cancelLogout" type="button" class="logout-dialog__cancel" autofocus>Batal</button>
            <button id="confirmLogout" type="button" class="logout-dialog__confirm">Ya, Keluar</button>
        </div>
    </div>
</dialog>
</main><script>
document.getElementById('togglePassword').addEventListener('click',()=>{const input=document.getElementById('password');const visible=input.type==='text';input.type=visible?'password':'text';const button=document.getElementById('togglePassword');button.textContent=visible?'Tampilkan':'Sembunyikan';button.setAttribute('aria-pressed',String(!visible));});
let token=null;
let menus=[];
let toppings=[];
let currentRole='kasir';
let optionsMenu=null;
let optionsQuantity=1;
let editingToppingId=null;
let currentCashierId=null;
let pendingCheckout=null;
let checkoutInFlight=false;
const productImages=Object.freeze({
    TOP001: '/images/menu/catalog/TOP001.webp', // Kerupuk Putih
    TOP002: '/images/menu/catalog/TOP002.webp', // Kerupuk Bunga
    TOP003: '/images/menu/catalog/TOP003.webp', // Kerupuk Tangga
    TOP004: '/images/menu/catalog/TOP004.webp', // Siomay Kering
    TOP005: '/images/menu/catalog/TOP005.webp', // Mie Dara
    TOP006: '/images/menu/catalog/TOP006.webp', // Makaroni
    TOP007: '/images/menu/catalog/TOP007.webp', // Pilus Cikur
    TOP008: '/images/menu/catalog/TOP008.webp', // Kerupuk Rafael
    TOP009: '/images/menu/catalog/TOP009.webp', // Kerupuk Warna-warni
    TOP010: '/images/menu/catalog/TOP010.webp', // Cuanki Lidah
    TOP011: '/images/menu/catalog/TOP011.webp', // Chikuwa
    TOP012: '/images/menu/catalog/TOP012.webp', // Dumpling Keju
    TOP013: '/images/menu/catalog/TOP013.webp', // Pakcoy
    TOP014: '/images/menu/catalog/TOP014.webp', // Jamur Enoki
    TOP015: '/images/menu/catalog/TOP015.webp', // Dumpling Ayam
    TOP016: '/images/menu/catalog/TOP016.webp', // Ceker
    TOP017: '/images/menu/catalog/TOP017.webp', // Bakso Daging
    TOP018: '/images/menu/catalog/TOP018.webp', // Sosis Merah
    TOP019: '/images/menu/catalog/TOP019.webp', // Kol
    TOP020: '/images/menu/catalog/TOP020.webp', // Telur Puyuh
    TOP021: '/images/menu/catalog/TOP021.webp', // Sosis
    TOP022: '/images/menu/catalog/TOP022.webp', // Tahu Bakso
    TOP023: '/images/menu/catalog/TOP023.webp', // Bakso Urat Jumbo
    TOP024: '/images/menu/catalog/TOP024.webp', // Enoki Beef
    TOP025: '/images/menu/catalog/TOP025.webp', // Odeng
    TOP026: '/images/menu/catalog/TOP026.webp', // Sosis Jumbo
    TOP027: '/images/menu/catalog/TOP027.webp', // Mie Telur
    TOP028: '/images/menu/catalog/TOP028.webp', // Mie Instan
    TOP029: '/images/menu/catalog/TOP029.webp', // Mie Glosor
    TOP030: '/images/menu/catalog/TOP030.webp', // Kwetiau
    TOP031: '/images/menu/catalog/TOP031.webp', // Sawi Hijau
    TOP032: '/images/menu/catalog/TOP032.webp', // Tauge
    TOP033: '/images/menu/catalog/TOP033.webp', // Wortel
    TOP034: '/images/menu/catalog/TOP034.webp', // Daun Bawang
    TOP035: '/images/menu/catalog/TOP035.webp', // Jagung Manis
    TOP036: '/images/menu/catalog/TOP036.webp', // Telur Ayam
    TOP037: '/images/menu/catalog/TOP037.webp', // Cilok
    TOP038: '/images/menu/catalog/TOP038.webp', // Batagor Kering
    TOP039: '/images/menu/catalog/TOP039.webp', // Bakso Ikan
    TOP040: '/images/menu/catalog/TOP040.webp', // Crab Stick
    TOP041: '/images/menu/catalog/TOP041.webp', // Fish Roll
    TOP042: '/images/menu/catalog/TOP042.webp', // Tulang
    MIN001: '/images/menu/catalog/MIN001.webp', // Air Mineral
    MIN002: '/images/menu/catalog/MIN002.webp', // Es Teh Manis
    MIN003: '/images/menu/catalog/MIN003.webp', // Teh Tawar
    MIN004: '/images/menu/catalog/MIN004.webp', // Es Jeruk
    MIN005: '/images/menu/catalog/MIN005.webp', // Lemon Tea
    MIN006: '/images/menu/catalog/MIN006.webp', // Nutrisari Es
    MIN007: '/images/menu/catalog/MIN007.webp', // Pop Ice
    MIN008: '/images/menu/catalog/MIN008.webp', // Cappuccino Cincau
    MIN009: '/images/menu/catalog/MIN009.webp', // Milo Es
    MIN010: '/images/menu/catalog/MIN010.webp', // Susu Cokelat
    MIN011: '/images/menu/catalog/MIN011.webp', // Matcha Latte
    MIN012: '/images/menu/catalog/MIN012.webp', // Thai Tea
    MIN013: '/images/menu/catalog/MIN013.webp', // Es Kopi Susu
    MIN014: '/images/menu/catalog/MIN014.webp', // Teh Tarik
    MIN015: '/images/menu/catalog/MIN015.webp', // Es Cokelat
});
let selectedCategory='semua';
const cart=new Map();
const rupiah=new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0});
const shortDate=new Intl.DateTimeFormat('id-ID',{day:'2-digit',month:'2-digit',timeZone:'Asia/Jakarta'});
const timeOnly=new Intl.DateTimeFormat('id-ID',{hour:'2-digit',minute:'2-digit',timeZone:'Asia/Jakarta'});
function orderLabel(order){const number=order?.daily_number!=null?`#${order.daily_number}`:(order?.id!=null?`#${order.id}`:'—');const date=order?.created_at?shortDate.format(new Date(order.created_at)):null;return date?`${number} · ${date}`:number;}
const message=document.getElementById('message');
function cartLineKey(menu,toppingPicks){const normalizedToppings=[...toppingPicks].map(pick=>({topping_id:Number(pick.topping_id),jumlah:Number(pick.jumlah)})).sort((a,b)=>a.topping_id-b.topping_id);return JSON.stringify([String(menu.kode),normalizedToppings]);}
function pendingCheckoutStorageKey(cashierId=currentCashierId){if(cashierId===null||cashierId===undefined||String(cashierId)===''){return null;}return 'kasir.pendingCheckout.v1.'+encodeURIComponent(String(cashierId));}
function readPendingCheckout(cashierId=currentCashierId){const storageKey=pendingCheckoutStorageKey(cashierId);if(!storageKey){return null;}try{const pending=JSON.parse(sessionStorage.getItem(storageKey)||'null');return pending&&String(pending.cashier_id)===String(cashierId)&&typeof pending.key==='string'&&pending.payload?pending:null;}catch{return null;}}
function savePendingCheckout(cashierId=currentCashierId){const storageKey=pendingCheckoutStorageKey(cashierId);if(!storageKey){return false;}try{if(pendingCheckout){if(String(pendingCheckout.cashier_id)!==String(cashierId)){return false;}sessionStorage.setItem(storageKey,JSON.stringify(pendingCheckout));}else{sessionStorage.removeItem(storageKey);}return true;}catch{return false;}}
function restorePendingCheckout(){if(!pendingCheckout||String(pendingCheckout.cashier_id)!==String(currentCashierId)){return;}const payload=pendingCheckout.payload;document.getElementById('customerName').value=payload.nama_pelanggan||'';document.getElementById('orderSpiceLevel').value=String(payload.level_pedas??payload.items?.[0]?.level_pedas??0);document.getElementById('orderNote').value=payload.catatan_pesanan??payload.items?.[0]?.catatan??'';document.getElementById('paymentMethod').value=payload.metode_pembayaran||'tunai';updatePaymentNote();for(const item of payload.items||[]){const menu=menus.find(candidate=>candidate.kode===item.kode_menu);if(menu){const toppingsPilihan=item.toppings||[];const key=cartLineKey(menu,toppingsPilihan);const existing=cart.get(key);cart.set(key,{menu,jumlah:Number(item.jumlah)+(existing?.jumlah||0),toppings:toppingsPilihan});}}document.getElementById('checkoutMessage').textContent='';renderCart();}

const kasirSessionStorageKey='kasir_session';
function saveKasirSession(session){try{sessionStorage.setItem(kasirSessionStorageKey,JSON.stringify(session));return true;}catch{return false;}}
function readKasirSession(){try{const session=JSON.parse(sessionStorage.getItem(kasirSessionStorageKey)||'null');if(!session||typeof session.token!=='string'||!session.token||session.cashierId===null||session.cashierId===undefined||String(session.cashierId)===''){return null;}return session;}catch{return null;}}
function clearKasirSession(){try{sessionStorage.removeItem(kasirSessionStorageKey);}catch{}}
async function restoreKasirSession(){
    const session=readKasirSession();
    if(!session){return;}
    token=session.token;
    currentRole=session.role||'kasir';
    currentCashierId=String(session.cashierId);
    pendingCheckout=readPendingCheckout(currentCashierId);
    document.getElementById('staffLabel').textContent=`${session.name||''} · ${currentRole}`;
    document.getElementById('loginCard').classList.add('hidden');
    document.getElementById('workArea').classList.remove('hidden');
    document.body.classList.add('pos-active');
    setCartDrawer(false);
    await loadMenu();
    restorePendingCheckout();
    await loadOrders();
}

async function api(path,options={}){const headers={'Accept':'application/json','Content-Type':'application/json',...(options.headers||{})};if(token)headers.Authorization='Bearer '+token;const controller=new AbortController();const timeout=window.setTimeout(()=>controller.abort(),12000);let response;try{response=await fetch(path,{...options,headers,signal:controller.signal});}catch(error){if(error.name==='AbortError'){throw new Error(`Request ${path} melewati batas waktu 12 detik.`);}throw new Error(`Tidak dapat menghubungi ${path}: ${error.message||'periksa koneksi layanan.'}`);}finally{window.clearTimeout(timeout);}const data=await response.json().catch(()=>({}));if(!response.ok){const detail=data.detail||data.message||Object.values(data.errors||{}).flat().join(' ');const reason=response.status===401?'Sesi kasir berakhir. Silakan masuk kembali.':detail||response.statusText||'permintaan ditolak';const error=new Error(`${path} gagal (HTTP ${response.status}): ${reason}`);error.status=response.status;throw error;}return data;}
function setCartDrawer(isOpen){const panel=document.getElementById('cartCard');const toggle=document.getElementById('toggleCart');panel.classList.toggle('cart-open',isOpen);toggle.setAttribute('aria-expanded',String(isOpen));}
function setScreen(screen){const catalog=screen==='catalog';document.getElementById('catalogCard').classList.toggle('hidden',!catalog);document.getElementById('cartCard').classList.toggle('hidden',!catalog);document.getElementById('toggleCart').classList.toggle('hidden',!catalog);if(!catalog){setCartDrawer(false);}document.getElementById('ordersCard').classList.toggle('hidden',screen!=='history');document.getElementById('toppingsCard').classList.toggle('hidden',screen!=='toppings');document.getElementById('catalogTab').classList.toggle('active',catalog);document.getElementById('historyTab').classList.toggle('active',screen==='history');if(screen==='history'){loadOrders();}if(screen==='toppings'){loadToppingAdmin();}}
document.getElementById('toggleCart').addEventListener('click',()=>setCartDrawer(true));
document.getElementById('closeCart').addEventListener('click',()=>setCartDrawer(false));
function updatePaymentNote(){const isQris=document.getElementById('paymentMethod').value==='QRIS';const note=document.getElementById('paymentNote');note.textContent='Pembayaran tunai dicatat bersama pesanan.';note.classList.toggle('hidden',isQris);document.getElementById('qrisInstructions').classList.toggle('hidden',!isQris);}
document.getElementById('paymentMethod').addEventListener('change',updatePaymentNote);
document.getElementById('closeCheckoutSuccess').addEventListener('click',()=>document.getElementById('checkoutSuccess').close());
document.getElementById('requestQrisReview').addEventListener('click',async event=>{const button=event.currentTarget;const message=document.getElementById('qrisReviewMessage');const orderId=button.dataset.orderId;if(!orderId||button.disabled)return;button.disabled=true;message.classList.remove('hidden');message.textContent='Mengajukan pemeriksaan…';try{const result=await api(`/api/v1/pesanan/${orderId}/pembayaran/qris/ajukan-konfirmasi`,{method:'POST',body:JSON.stringify({})});message.textContent=result.message||'Menunggu Verifikasi Pembayaran.';document.getElementById('successPaymentStatus').textContent='Menunggu Verifikasi Pembayaran';button.classList.add('hidden');}catch(error){message.textContent=error.message;button.disabled=false;}});
document.getElementById('catalogTab').addEventListener('click',()=>setScreen('catalog'));
document.getElementById('historyTab').addEventListener('click',()=>setScreen('history'));

document.getElementById('loginForm').addEventListener('submit',async event=>{event.preventDefault();const button=document.getElementById('loginButton');const loginMessage=document.getElementById('loginMessage');button.disabled=true;button.textContent='Memeriksa…';loginMessage.textContent='';try{const data=await api('/api/v1/kasir/login',{method:'POST',body:JSON.stringify({email:document.getElementById('email').value,password:document.getElementById('password').value})});const cashierId=data.user?.id;if(cashierId===undefined||cashierId===null){throw new Error('Identitas akun kasir tidak tersedia.');}token=data.access_token;currentRole=data.user?.role||'kasir';currentCashierId=String(cashierId);pendingCheckout=readPendingCheckout(currentCashierId);saveKasirSession({token,role:currentRole,cashierId:currentCashierId,name:data.user?.name||data.user?.email||''});document.getElementById('staffLabel').textContent=`${data.user?.name||data.user?.email||''} · ${currentRole}`;document.getElementById('loginCard').classList.add('hidden');document.getElementById('workArea').classList.remove('hidden');document.body.classList.add('pos-active');setCartDrawer(false);await loadMenu();restorePendingCheckout();await loadOrders();}catch(error){loginMessage.textContent=error.message;}finally{button.disabled=false;button.textContent='Masuk';}});

function productArt(menu,compact=false){const visual=document.createElement('div');const category=String(menu.kategori||'menu').toLocaleLowerCase('id-ID').replace(/[^a-z0-9-]/g,'-');visual.className='product-art category-'+category+(compact?' compact':'');const imagePath=productImages[menu.kode]||menu.foto_url;if(imagePath){visual.setAttribute('role','img');visual.setAttribute('aria-label','Foto '+menu.nama_menu);const image=document.createElement('img');image.src=imagePath;image.alt=menu.nama_menu;image.loading='lazy';image.decoding='async';image.onerror=()=>{visual.replaceChildren();renderProductFallback(visual,menu);};visual.append(image);}else{renderProductFallback(visual,menu);}return visual;}
function renderProductFallback(visual,menu){const category=String(menu.kategori||'menu').toLocaleLowerCase('id-ID');const symbols={ayam:'🍗',bakso:'🍡',kerupuk:'🥠',mi:'🍜',minuman:'🥤',pelengkap:'🍢',sayuran:'🥬',sosis:'🌭',suki:'🍢',telur:'🥚'};visual.classList.add('product-art--fallback');visual.setAttribute('role','img');visual.setAttribute('aria-label',`Ilustrasi kategori ${category} untuk ${menu.nama_menu}; foto produk belum tersedia`);const symbol=document.createElement('span');symbol.className='product-art__symbol';symbol.setAttribute('aria-hidden','true');symbol.textContent=symbols[category]||'🍲';const categoryLabel=document.createElement('span');categoryLabel.className='product-art__category';categoryLabel.textContent=category;const note=document.createElement('span');note.className='product-art__note';note.textContent='Foto produk belum tersedia';visual.append(symbol,categoryLabel,note);}
function renderCategories(){const list=document.getElementById('categoryList');list.replaceChildren();const categories=['semua',...new Set(menus.map(menu=>menu.kategori).filter(Boolean))];categories.forEach(category=>{const button=document.createElement('button');button.type='button';button.className=`category-button${selectedCategory===category?' active':''}`;button.textContent=category==='semua'?'Semua':category;button.addEventListener('click',()=>{selectedCategory=category;renderCategories();renderMenus();});list.append(button);});}
function renderMenus(){const grid=document.getElementById('menuGrid');grid.replaceChildren();const query=document.getElementById('menuSearch').value.trim().toLocaleLowerCase('id-ID');const sort=document.getElementById('sortMenu').value;let visible=menus.filter(menu=>(selectedCategory==='semua'||menu.kategori===selectedCategory)&&(!query||`${menu.nama_menu} ${menu.kode} ${menu.kategori} ${menu.deskripsi||''}`.toLocaleLowerCase('id-ID').includes(query)));visible=[...visible].sort((a,b)=>sort==='price-asc'?Number(a.harga)-Number(b.harga):sort==='price-desc'?Number(b.harga)-Number(a.harga):a.nama_menu.localeCompare(b.nama_menu,'id'));document.getElementById('menuEmpty').classList.toggle('hidden',visible.length>0);visible.forEach(menu=>{const card=document.createElement('article');card.className='menu-item';card.append(productArt(menu));const category=document.createElement('p');category.textContent=menu.kategori||'Menu';const title=document.createElement('h3');title.textContent=menu.nama_menu;const code=document.createElement('p');code.textContent=`${menu.kode} · Stok ${menu.stok} ${menu.satuan||''}`;const price=document.createElement('strong');price.className='price';price.textContent=rupiah.format(Number(menu.harga));const button=document.createElement('button');button.type='button';const unavailable=menu.tersedia===false||(menu.stok!==null&&menu.stok!==undefined&&Number(menu.stok)<1);button.disabled=unavailable;button.textContent=menu.tersedia===false?'Tidak tersedia':menu.stok!==null&&menu.stok!==undefined&&Number(menu.stok)<1?'Stok habis':'Tambah ke keranjang';button.addEventListener('click',()=>openItemOptions(menu));const description=document.createElement('p');description.className='menu-description';description.textContent=menu.deskripsi||'';card.append(category,title,description,code,price,button);grid.append(card);});}
function updateOptionsPreview(){if(!optionsMenu)return;const inCart=[...cart.values()].filter(item=>item.menu.kode===optionsMenu.kode).reduce((sum,item)=>sum+Number(item.jumlah),0);const available=optionsMenu.stok===null||optionsMenu.stok===undefined?99:Math.max(0,Number(optionsMenu.stok)-inCart);optionsQuantity=Math.min(Math.max(1,optionsQuantity),Math.max(1,available));document.getElementById('optionsQuantity').textContent=String(optionsQuantity);document.getElementById('optionsUnitPrice').textContent=rupiah.format(Number(optionsMenu.harga));document.getElementById('optionsSubtotal').textContent=rupiah.format(Number(optionsMenu.harga)*optionsQuantity);document.getElementById('decreaseOptionsQuantity').disabled=optionsQuantity<=1;document.getElementById('increaseOptionsQuantity').disabled=optionsMenu.stok!==null&&optionsMenu.stok!==undefined&&optionsQuantity>=available;document.getElementById('addConfiguredItem').disabled=available<1;}
function openItemOptions(menu){optionsMenu=menu;optionsQuantity=1;document.getElementById('optionsMenuLabel').textContent=`${menu.nama_menu} · ${menu.kode}`;const art=document.getElementById('optionsMenuArt');art.replaceChildren(productArt(menu));updateOptionsPreview();document.getElementById('itemOptions').showModal();}
document.getElementById('decreaseOptionsQuantity').addEventListener('click',()=>{optionsQuantity=Math.max(1,optionsQuantity-1);updateOptionsPreview();});
document.getElementById('increaseOptionsQuantity').addEventListener('click',()=>{optionsQuantity+=1;updateOptionsPreview();});
document.getElementById('cancelOptions').addEventListener('click',()=>{optionsMenu=null;document.getElementById('itemOptions').close();});
document.getElementById('itemOptionsForm').addEventListener('submit',event=>{event.preventDefault();if(!optionsMenu)return;const totalMenuQuantity=[...cart.values()].filter(item=>item.menu.kode===optionsMenu.kode).reduce((sum,item)=>sum+Number(item.jumlah),0)+optionsQuantity;if(optionsMenu.stok!==null&&optionsMenu.stok!==undefined&&totalMenuQuantity>Number(optionsMenu.stok)){document.getElementById('checkoutMessage').textContent=`Stok ${optionsMenu.nama_menu} hanya ${optionsMenu.stok}.`;return;}const selectedToppings=[];const key=cartLineKey(optionsMenu,selectedToppings);const existing=cart.get(key);cart.set(key,{menu:optionsMenu,jumlah:optionsQuantity+(existing?.jumlah||0),toppings:selectedToppings});document.getElementById('itemOptions').close();optionsMenu=null;renderCart();});
function renderToppingChoices(selectedToppings=[]){const list=document.getElementById('toppingChoices');list.replaceChildren();const activeToppings=toppings.filter(topping=>topping.aktif===undefined||topping.aktif===true||topping.aktif===1||topping.aktif==='1');document.getElementById('toppingSection').classList.toggle('hidden',activeToppings.length===0);activeToppings.forEach(topping=>{const selected=selectedToppings.find(pick=>Number(pick.topping_id)===Number(topping.id));const label=document.createElement('label');label.className='topping-option';const details=document.createElement('span');details.className='topping-option__details';const checkbox=document.createElement('input');checkbox.type='checkbox';checkbox.value=topping.id;checkbox.checked=Boolean(selected);const name=document.createElement('span');name.className='topping-option__name';const title=document.createElement('strong');title.textContent=topping.nama;const price=document.createElement('small');price.textContent=`Tambahan ${rupiah.format(Number(topping.harga))}${topping.pakai_stok?` · stok ${topping.stok}`:''}`;name.append(title,price);details.append(checkbox,name);const quantity=document.createElement('input');quantity.type='number';quantity.min='1';quantity.max='20';quantity.value=String(selected?.jumlah||1);quantity.className='topping-quantity';quantity.dataset.toppingId=topping.id;quantity.disabled=!selected;quantity.setAttribute('aria-label',`Jumlah ${topping.nama}`);checkbox.addEventListener('change',()=>{quantity.disabled=!checkbox.checked;});label.append(details,quantity);list.append(label);});}
function selectedToppingPicks(){return [...document.querySelectorAll('#toppingChoices input[type=checkbox]:checked')].map(check=>({topping_id:Number(check.value),jumlah:Number(document.querySelector(`.topping-quantity[data-topping-id="${check.value}"]`).value)}));}
async function loadMenu(){const status=document.getElementById('menuMessage');status.textContent='Memuat katalog menu…';status.className='muted';try{const result=await api('/api/v1/menu');if(!Array.isArray(result.data)){throw new Error('/api/v1/menu tidak mengembalikan daftar menu.');}menus=result.data;status.textContent=menus.length?`${menus.length} menu tersedia`:'Belum ada menu yang tersedia.';status.className='muted';renderCategories();renderMenus();}catch(error){status.textContent=`Katalog gagal dimuat dari /api/v1/menu: ${error.message}`;status.className='error';renderCategories();renderMenus();}}
function changeCart(lineKey,amount){if(pendingCheckout){return;}const existing=cart.get(lineKey);if(!existing)return;const quantity=Number(existing.jumlah)+amount;const totalMenuQuantity=[...cart.values()].filter(item=>item.menu.kode===existing.menu.kode).reduce((sum,item)=>sum+Number(item.jumlah),0)+amount;if(quantity<1){cart.delete(lineKey);}else if(existing.menu.stok===null||existing.menu.stok===undefined||totalMenuQuantity<=Number(existing.menu.stok)){cart.set(lineKey,{...existing,jumlah:quantity});}else{document.getElementById('checkoutMessage').textContent=`Stok ${existing.menu.nama_menu} hanya ${existing.menu.stok}.`;return;}document.getElementById('checkoutMessage').textContent='';renderCart();}
function cartItemSubtotal(item,levelPedas=0){const quantity=Number(item.jumlah);const spicySurcharge=Number(levelPedas)>=4?5000:0;const toppingTotal=(item.toppings||[]).reduce((sum,pick)=>{const topping=toppings.find(candidate=>Number(candidate.id)===Number(pick.topping_id));return sum+Number(topping?.harga||0)*Number(pick.jumlah)*quantity;},0);return(Number(item.menu.harga)+spicySurcharge)*quantity+toppingTotal;}
function renderCart(){const lines=document.getElementById('cartLines');lines.replaceChildren();let count=0;let total=0;const orderSpice=Number(document.getElementById('orderSpiceLevel').value||0);if(!cart.size){const empty=document.createElement('div');empty.className='empty-state';empty.textContent='Keranjang masih kosong.';lines.append(empty);}cart.forEach((item,lineKey)=>{const {menu,jumlah}=item;count+=Number(jumlah);const subtotal=cartItemSubtotal(item,orderSpice);total+=subtotal;const line=document.createElement('article');line.className='cart-line cart-item-card';line.append(productArt(menu,true));const content=document.createElement('div');content.className='cart-line__content';const titleRow=document.createElement('div');titleRow.className='cart-line__title';const title=document.createElement('strong');title.textContent=menu.nama_menu;const quantityLabel=document.createElement('span');quantityLabel.className='status-badge';quantityLabel.textContent=`${jumlah} porsi`;titleRow.append(title,quantityLabel);const details=document.createElement('div');details.className='cart-line__details';const addDetail=(labelText,valueText,strong=false)=>{const row=document.createElement('div');row.className='cart-detail-row';const label=document.createElement('span');label.className='cart-detail-label';label.textContent=labelText;const value=document.createElement(strong?'strong':'span');value.className='cart-detail-value';value.textContent=valueText;row.append(label,value);details.append(row);};addDetail('Harga satuan',rupiah.format(Number(menu.harga)));addDetail('Subtotal item',rupiah.format(subtotal),true);content.append(titleRow,details);const actions=document.createElement('div');actions.className='cart-line__actions';const quantityControls=document.createElement('div');quantityControls.className='quantity';[['−',-1],['+',1]].forEach(([label,delta])=>{const button=document.createElement('button');button.type='button';button.className='button-secondary';button.textContent=label;button.setAttribute('aria-label',`${label==='+'?'Tambah':'Kurangi'} jumlah ${menu.nama_menu}`);button.addEventListener('click',()=>changeCart(lineKey,delta));button.disabled=pendingCheckout!==null;quantityControls.append(button);});actions.append(quantityControls);const remove=document.createElement('button');remove.type='button';remove.className='button-secondary';remove.textContent='Hapus';remove.setAttribute('aria-label',`Hapus ${menu.nama_menu} dari keranjang`);remove.disabled=pendingCheckout!==null;remove.addEventListener('click',()=>{if(!pendingCheckout){cart.delete(lineKey);renderCart();}});actions.append(remove);content.append(actions);line.append(content);lines.append(line);});document.getElementById('cartCount').textContent=`${count} item`;document.getElementById('cartToggleCount').textContent=String(count);document.getElementById('cartSubtotal').textContent=rupiah.format(total);document.getElementById('cartTotal').textContent=rupiah.format(total);document.getElementById('checkoutButton').disabled=checkoutInFlight||(!cart.size&&!pendingCheckout);document.getElementById('checkoutButton').textContent=checkoutInFlight?'Menyimpan pesanan…':'Buat Pesanan';document.getElementById('customerName').disabled=pendingCheckout!==null;document.getElementById('orderSpiceLevel').disabled=pendingCheckout!==null;document.getElementById('orderNote').disabled=pendingCheckout!==null;document.getElementById('paymentMethod').disabled=pendingCheckout!==null;}
document.getElementById('orderSpiceLevel').addEventListener('change',renderCart);
document.getElementById('orderNote').addEventListener('input',()=>{if(pendingCheckout)return;document.getElementById('checkoutMessage').textContent='';});
document.getElementById('menuSearch').addEventListener('input',renderMenus);
document.getElementById('sortMenu').addEventListener('change',renderMenus);
document.getElementById('reloadMenu').addEventListener('click',loadMenu);
async function handleCheckoutSubmit(event) {
    event.preventDefault();

    if (checkoutInFlight) {
        return;
    }

    const checkoutForm = event.currentTarget;
    const button = document.getElementById('checkoutButton');
    const output = document.getElementById('checkoutMessage');

    if (!cart.size && !pendingCheckout) {
        output.className = 'hidden';
        output.textContent = '';
        return;
    }

    if (!pendingCheckout) {
        pendingCheckout = {
            cashier_id: currentCashierId,
            key: crypto.randomUUID(),
            payload: {
                nama_pelanggan: document.getElementById('customerName').value.trim(),
                metode_pembayaran: document.getElementById('paymentMethod').value || null,
                level_pedas: Number(document.getElementById('orderSpiceLevel').value || 0),
                catatan_pesanan: document.getElementById('orderNote').value.trim() || null,
                items: [...cart.values()].map(({menu, jumlah}) => ({
                    kode_menu: menu.kode,
                    jumlah,
                    level_pedas: Number(document.getElementById('orderSpiceLevel').value || 0),
                    catatan: document.getElementById('orderNote').value.trim() || null,
                })),
            },
        };

        if (!savePendingCheckout()) {
            pendingCheckout = null;
            output.className = 'muted';
            output.textContent = 'Browser tidak dapat menyimpan sesi checkout untuk retry yang aman. Izinkan penyimpanan sesi lalu coba lagi.';
            renderCart();
            return;
        }
    }

    checkoutInFlight = true;
    button.disabled = true;
    document.getElementById('logout').disabled = true;
    button.textContent = 'Menyimpan pesanan…';
    output.textContent = '';

    try {
        const submittedPayload = pendingCheckout.payload;
        const result = await api('/api/v1/pesanan', {
            method: 'POST',
            headers: {'Idempotency-Key': pendingCheckout.key},
            body: JSON.stringify(submittedPayload),
        });
        const order = result.data;
        const paymentMethod = order.metode_pembayaran || submittedPayload.metode_pembayaran || '—';
        const statusLabels = {menunggu: 'Menunggu', diterima: 'Diterima', dimasak: 'Dimasak', siap: 'Siap disajikan', selesai: 'Selesai', dibatalkan: 'Dibatalkan'};

        document.getElementById('successOrderNumber').textContent = orderLabel(order);
        document.getElementById('successOrderStatus').textContent = statusLabels[order.status] || order.status || '—';
        document.getElementById('successPaymentMethod').textContent = paymentMethod === 'tunai' ? 'Tunai' : paymentMethod;
        const paymentStatusLabels = {menunggu_pembayaran: 'Menunggu Pembayaran', menunggu_konfirmasi_admin: 'Menunggu Verifikasi Pembayaran', lunas: 'Berhasil', ditolak: 'Tidak berhasil'};
        document.getElementById('successPaymentStatus').textContent = paymentStatusLabels[order.status_pembayaran] || (paymentMethod === 'tunai' ? 'Tunai' : 'Belum tersedia');
        document.getElementById('successOrderTotal').textContent = rupiah.format(Number(order.total_harga ?? order.harga ?? 0));
        document.getElementById('successQrisNotice').classList.toggle('hidden', paymentMethod !== 'QRIS');
        const qrisReviewButton=document.getElementById('requestQrisReview');
        qrisReviewButton.dataset.orderId=paymentMethod==='QRIS'?String(order.id):'';
        qrisReviewButton.disabled=false;
        qrisReviewButton.classList.toggle('hidden',paymentMethod!=='QRIS'||order.status_pembayaran!=='menunggu_pembayaran');
        const qrisReviewMessage=document.getElementById('qrisReviewMessage');qrisReviewMessage.classList.add('hidden');qrisReviewMessage.textContent='';
        document.getElementById('checkoutSuccess').showModal();

        pendingCheckout = null;
        savePendingCheckout();
        cart.clear();
        checkoutForm.reset();
        updatePaymentNote();
        renderCart();
        output.className = 'hidden';
        output.textContent = '';
        await Promise.all([loadMenu(), loadOrders()]);
    } catch (error) {
        if (error.status === 422) {
            pendingCheckout = null;
            savePendingCheckout();
            renderCart();
        }

        output.className = 'error';
        output.textContent = error.message + (pendingCheckout
            ? ' Pesanan belum terkonfirmasi; kirim ulang checkout untuk menggunakan key idempotensi yang sama.'
            : '');
    } finally {
        checkoutInFlight = false;
        document.getElementById('logout').disabled = false;
        button.textContent = 'Buat Pesanan';
        renderCart();
    }
}

function openCheckoutConfirmation(){const lines=[...cart.values()];const details=lines.map(({menu,jumlah,toppings:chosen=[]})=>`${jumlah} × ${menu.nama_menu}${chosen.length?` · ${chosen.length} pilihan topping`:''}`).join('\n');const level=document.getElementById('orderSpiceLevel').value;const note=document.getElementById('orderNote').value.trim();document.getElementById('checkoutConfirmationSummary').textContent=`Pelanggan: ${document.getElementById('customerName').value.trim()} · ${document.getElementById('paymentMethod').selectedOptions?.[0]?.textContent||document.getElementById('paymentMethod').value}\nLevel pedas pesanan: ${level} · Catatan: ${note||'—'}\n${details}\nTotal perkiraan: ${document.getElementById('cartTotal').textContent}. Harga akhir dihitung kembali oleh server.`;document.getElementById('checkoutConfirmation').showModal();}
document.getElementById('checkoutForm').addEventListener('submit',event=>{event.preventDefault();if(pendingCheckout){void handleCheckoutSubmit(event);return;}if(!cart.size){void handleCheckoutSubmit(event);return;}openCheckoutConfirmation();});
document.getElementById('confirmCheckout').addEventListener('click',()=>{document.getElementById('checkoutConfirmation').close();void handleCheckoutSubmit({preventDefault(){},currentTarget:document.getElementById('checkoutForm')});});
document.getElementById('cancelCheckout').addEventListener('click',()=>document.getElementById('checkoutConfirmation').close());

async function loadToppingAdmin(){const message=document.getElementById('toppingAdminMessage');try{const result=await api('/api/v1/admin/toppings');const list=document.getElementById('toppingAdminList');list.replaceChildren();(result.data||[]).forEach(topping=>{const row=document.createElement('div');row.className='total-line';const label=document.createElement('span');label.textContent=`${topping.nama} · ${rupiah.format(Number(topping.harga))} · ${topping.aktif?'aktif':'nonaktif'}${topping.pakai_stok?` · stok ${topping.stok}`:''}`;const edit=document.createElement('button');edit.type='button';edit.className='button-secondary';edit.textContent='Ubah';edit.addEventListener('click',()=>{editingToppingId=topping.id;document.getElementById('toppingName').value=topping.nama;document.getElementById('toppingPrice').value=topping.harga;document.getElementById('toppingActive').checked=topping.aktif;document.getElementById('toppingHasStock').checked=topping.pakai_stok;document.getElementById('toppingStock').value=topping.stok??'';});const toggle=document.createElement('button');toggle.type='button';toggle.className='button-secondary';toggle.textContent=topping.aktif?'Nonaktifkan':'Aktifkan';toggle.addEventListener('click',async()=>{await api(`/api/v1/admin/toppings/${topping.id}`,{method:'PATCH',body:JSON.stringify({...topping,aktif:!topping.aktif})});await loadToppingAdmin();await loadMenu();});row.append(label,edit,toggle);list.append(row);});message.textContent='';}catch(error){message.textContent=error.message;}}
document.getElementById('toppingForm').addEventListener('submit',async event=>{event.preventDefault();const message=document.getElementById('toppingAdminMessage');try{const payload={nama:document.getElementById('toppingName').value,harga:Number(document.getElementById('toppingPrice').value),aktif:document.getElementById('toppingActive').checked,pakai_stok:document.getElementById('toppingHasStock').checked,stok:document.getElementById('toppingHasStock').checked?Number(document.getElementById('toppingStock').value):null};await api(editingToppingId?`/api/v1/admin/toppings/${editingToppingId}`:'/api/v1/admin/toppings',{method:editingToppingId?'PATCH':'POST',body:JSON.stringify(payload)});editingToppingId=null;event.currentTarget.reset();document.getElementById('toppingActive').checked=true;message.textContent='Topping berhasil disimpan.';await loadToppingAdmin();await loadMenu();}catch(error){message.textContent=error.message;}});

async function loadOrders(){message.textContent='Memuat riwayat…';message.className='muted';try{const data=await api('/api/v1/pesanan');loadedOrders=Array.isArray(data.data)?data.data:[];renderOrders();}catch(error){message.textContent=`Riwayat gagal dimuat: ${error.message}`;message.className='error';}}
let loadedOrders=[];
const orderSearch=document.getElementById('orderSearch');
const clearOrderSearch=document.getElementById('clearOrderSearch');
function orderSearchText(order){const items=Array.isArray(order.items)?order.items:[];const menuDetails=items.map(item=>[item.nama_menu,...(item.toppings||[]).map(topping=>topping.nama_snapshot),item.catatan].filter(Boolean).join(' ')).join(' ');return [order.daily_number,order.id,order.nama_pelanggan,order.nama_menu,menuDetails,order.status,order.status_pembayaran,order.metode_pembayaran].filter(value=>value!==null&&value!==undefined).join(' ').toLocaleLowerCase('id-ID');}
function renderOrders(){const body=document.getElementById('orders');body.replaceChildren();const rawQuery=orderSearch.value.trim();const query=rawQuery.toLocaleLowerCase('id-ID').replace(/^#/,'');const visibleOrders=query?loadedOrders.filter(order=>orderSearchText(order).includes(query)):loadedOrders;clearOrderSearch.classList.toggle('hidden',!rawQuery);document.getElementById('ordersEmpty').classList.toggle('hidden',loadedOrders.length>0);document.getElementById('ordersSearchEmpty').classList.toggle('hidden',!(loadedOrders.length>0&&visibleOrders.length===0));for(const order of visibleOrders){const tr=document.createElement('tr');const number=document.createElement('td');number.textContent=`${orderLabel(order)} · ${order.created_at?timeOnly.format(new Date(order.created_at)):'—'}`;tr.append(number);const customer=document.createElement('td');customer.textContent=order.nama_pelanggan||'—';tr.append(customer);const details=document.createElement('td');const items=Array.isArray(order.items)?order.items:[];const itemDetails=items.length?items.map(item=>`${item.nama_menu} × ${item.jumlah} · Pedas ${item.level_pedas??0}/10${(item.toppings||[]).length?' · '+item.toppings.map(t=>`${t.nama_snapshot} × ${t.jumlah}`).join(', '):''}${item.catatan?' · '+item.catatan:''}`).join(' | '):order.nama_menu||'—';details.textContent=order.catatan_pesanan?`${itemDetails} · Catatan pelanggan: ${order.catatan_pesanan}`:itemDetails;tr.append(details);const statusCell=document.createElement('td');const badge=document.createElement('span');badge.className='status-badge';badge.textContent=order.status||'—';statusCell.append(badge);tr.append(statusCell);const controls=document.createElement('td');if(['menunggu','diterima'].includes(order.status)){const reason=document.createElement('input');reason.placeholder='Alasan pembatalan';reason.setAttribute('aria-label','Alasan pembatalan');const cancel=document.createElement('button');cancel.type='button';cancel.textContent='Batalkan';cancel.addEventListener('click',async()=>{try{if(!reason.value.trim())throw new Error('Alasan pembatalan wajib diisi.');await api(`/api/v1/pesanan/${order.id}/perubahan-status`,{method:'POST',body:JSON.stringify({status:'dibatalkan',alasan_pembatalan:reason.value.trim()})});await Promise.all([loadOrders(),loadMenu()]);}catch(error){message.textContent=error.message;message.className='error';}});controls.append(reason,cancel);}else if(order.status==='siap'){const complete=document.createElement('button');complete.type='button';complete.textContent='Tandai Selesai';complete.addEventListener('click',async()=>{try{await api(`/api/v1/pesanan/${order.id}/perubahan-status`,{method:'POST',body:JSON.stringify({status:'selesai'})});await loadOrders();}catch(error){message.textContent=error.message;message.className='error';}});controls.append(complete);}else if(order.status==='dimasak'){controls.textContent='Pesanan sedang dimasak.';}else if(order.status==='selesai'){controls.textContent='Pesanan sudah selesai disajikan.';}else if(order.status==='dibatalkan'){controls.textContent=`Dibatalkan: ${order.alasan_pembatalan||'—'}`;}else{controls.textContent='—';}tr.append(controls);body.append(tr);}const summary=query?`${visibleOrders.length} dari ${loadedOrders.length} pesanan cocok dengan pencarian.`:`${loadedOrders.length} pesanan ditampilkan.`;message.textContent=loadedOrders.length?summary:'';message.className=loadedOrders.length?'muted':'hidden';}
orderSearch.addEventListener('input',renderOrders);
orderSearch.addEventListener('search',renderOrders);
clearOrderSearch.addEventListener('click',()=>{orderSearch.value='';renderOrders();orderSearch.focus();});
document.getElementById('reload').addEventListener('click',loadOrders);
window.setInterval(()=>{if(!document.getElementById('ordersCard').classList.contains('hidden')&&token){loadOrders();}},8000);window.setInterval(()=>{if(token&&document.visibilityState==='visible'){loadMenu();}},30000);
document.getElementById('logout').addEventListener('click',()=>document.getElementById('logoutConfirmation').showModal());document.getElementById('cancelLogout').addEventListener('click',()=>document.getElementById('logoutConfirmation').close());document.getElementById('confirmLogout').addEventListener('click',async()=>{try{await api('/api/v1/kasir/logout',{method:'POST'});}catch{}clearKasirSession();token=null;currentCashierId=null;pendingCheckout=null;cart.clear();document.getElementById('checkoutForm').reset();document.getElementById('workArea').classList.add('hidden');document.body.classList.remove('pos-active');setCartDrawer(false);document.getElementById('loginCard').classList.remove('hidden');document.getElementById('staffLabel').textContent='';document.getElementById('password').value='';renderCart();document.getElementById('logoutConfirmation').close();});
void restoreKasirSession();
</script></body></html>
