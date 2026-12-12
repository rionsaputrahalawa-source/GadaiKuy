figma.showUI(__html__, { width: 370, height: 345, title: 'GadaiKuy · Impor desain' });

function paint(hex) {
  const n = parseInt(hex.replace('#',''),16);
  return {type:'SOLID', color:{r:(n>>16)/255, g:((n>>8)&255)/255, b:(n&255)/255}};
}
function frame(name,parent) {
  const node = figma.createFrame();
  if (parent) parent.appendChild(node);
  node.name = name;
  node.fills = [];
  node.clipsContent = false;
  return node;
}
function auto(node,direction,gap) {
  node.layoutMode = direction;
  node.primaryAxisSizingMode = 'AUTO';
  node.counterAxisSizingMode = 'AUTO';
  node.itemSpacing = gap;
}
const fontCache = new Map();
let availableFonts = [];
function styleWeight(style) {
  const name = style.toLowerCase().replace(/[ -]/g,'');
  if (name.includes('thin')) return 100;
  if (name.includes('extralight')) return 200;
  if (name.includes('light')) return 300;
  if (name.includes('medium')) return 500;
  if (name.includes('semibold')||name.includes('demi')) return 600;
  if (name.includes('extrabold')) return 800;
  if (name.includes('black')||name.includes('heavy')) return 900;
  if (name.includes('bold')) return 700;
  return 400;
}
async function fontFor(family,weight) {
  const key = family+' '+weight;
  if (fontCache.has(key)) return fontCache.get(key);
  const upright = availableFonts.filter(f => !/italic|oblique/i.test(f.style));
  for (const familyName of [family,'Plus Jakarta Sans','Inter','Roboto']) {
    const faces = upright.filter(f => f.family===familyName);
    faces.sort((a,b)=>Math.abs(styleWeight(a.style)-weight)-Math.abs(styleWeight(b.style)-weight));
    for (const face of faces) {
      try {
        await figma.loadFontAsync(face);
        fontCache.set(key,face);
        return face;
      } catch {}
    }
  }
  throw Error('Font untuk desain belum tersedia. Pasang Plus Jakarta Sans atau Inter terlebih dahulu.');
}
async function label(parent,value,size,weight,hex,family) {
  const font = await fontFor(family||'Plus Jakarta Sans',weight);
  const node = figma.createText();
  parent.appendChild(node);
  node.name = value;
  node.fontName = font;
  node.fontSize = size;
  node.characters = value;
  if (hex) node.fills = [paint(hex)];
  return node;
}
async function screenFrom(source,parent) {
  const screen = frame(source.name,parent);
  screen.resizeWithoutConstraints(source.w,source.h);
  screen.clipsContent = true;
  const artwork = figma.createNodeFromSvg(source.geometry);
  screen.appendChild(artwork);
  artwork.name = 'Bidang dan ikon';
  artwork.x = artwork.y = 0;
  for (const info of source.images) {
    const bitmap = figma.createImage(new Uint8Array(info.bytes));
    const item = figma.createRectangle();
    screen.appendChild(item);
    item.name = info.name;
    item.resizeWithoutConstraints(info.w,info.h);
    item.x = info.x;
    item.y = info.y;
    item.fills = [{type:'IMAGE',scaleMode:'FIT',imageHash:bitmap.hash}];
  }
  for (const info of source.texts) {
    const item = await label(screen,info.value,info.size,info.weight,null,info.family);
    item.letterSpacing = {value:info.spacing,unit:'PIXELS'};
    item.fills = [{type:'SOLID',color:{r:info.color[0]/255,g:info.color[1]/255,b:info.color[2]/255},opacity:info.alpha}];
    item.x = info.x + (info.anchor==='middle' ? (info.w-item.width)/2 : info.anchor==='end' ? info.w-item.width : 0);
    item.y = info.y + (info.h-item.height)/2;
    if (info.group) item.name = info.group+' · '+info.value;
  }
  return screen;
}
const glyphs = {
  user:'<circle cx="12" cy="8" r="3.5"/><path d="M4.5 21v-2a7.5 7.5 0 0 1 15 0v2"/>',
  lock:'<rect x="4.5" y="10" width="15" height="11" rx="2.5"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 4.7v2"/>',
  eye:'<path d="M2 12s3.3-7 10-7 10 7 10 7-3.3 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
  hidden:'<path d="M3 3l18 18M9 5.5A11 11 0 0 1 12 5c6.7 0 10 7 10 7s-.9 1.7-2.4 3.5M6.2 6.5A18 18 0 0 0 2 12s3.3 7 10 7c1.6 0 2.9-.3 4.2-.9"/>',
  arrow:'<path d="M4 12h15m-6-6 6 6-6 6"/>',
  loading:'<path opacity=".4" d="M12 3a9 9 0 1 1-7.8 4.5"/><path d="M4.2 7.5A9 9 0 0 1 12 3"/>'
};
function icon(parent,key,color='78879a') {
  const svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="#'+color+'" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">'+glyphs[key]+'</svg>';
  const node = figma.createNodeFromSvg(svg);
  parent.appendChild(node);
  node.name = key;
  return node;
}
function variant(parent,name,direction,gap) {
  const component = figma.createComponent();
  parent.appendChild(component);
  component.name = 'Keadaan='+name;
  component.fills=[];
  auto(component,direction,gap);
  return component;
}
const fieldStates = [
  {name:'Awal',value:'Masukkan email atau ID pegawai',placeholder:true},
  {name:'Fokus',value:'ADM-014',focus:true},
  {name:'Kosong',value:'Masukkan email atau ID pegawai',placeholder:true,error:'Email atau ID Pegawai wajib diisi'},
  {name:'Email tidak valid',value:'admin@',error:'Format email tidak valid.'},
  {name:'Akun tidak sesuai',value:'ADM-014',error:'Email/ID atau kata sandi tidak sesuai'},
  {name:'Sandi tersembunyi',password:true,value:'••••••••••'},
  {name:'Sandi terlihat',password:true,visible:true,value:'ContohSandi26'}
];
async function inputVariant(parent,state) {
  const component = variant(parent,state.name,'VERTICAL',8);
  await label(component,state.password?'Kata Sandi':'Email atau ID Pegawai',14,650,'28364a');
  const box = frame('Kolom masukan',component);
  auto(box,'HORIZONTAL',12);
  box.primaryAxisSizingMode = 'FIXED';
  box.counterAxisSizingMode = 'FIXED';
  box.resizeWithoutConstraints(348,50);
  box.counterAxisAlignItems = 'CENTER';
  box.paddingLeft = box.paddingRight = 14;
  box.cornerRadius = 8;
  box.fills = [paint('ffffff')];
  box.strokes = [paint(state.error?'b82f34':state.focus?'314457':'cdd6de')];
  if (state.focus) box.effects = [{type:'DROP_SHADOW',visible:true,offset:{x:0,y:0},radius:0,spread:3,color:{r:.89,g:.91,b:.93,a:1},blendMode:'NORMAL'}];
  icon(box,state.password?'lock':'user');
  const text = await label(box,state.value,14,400,state.placeholder?'778594':'132339');
  text.layoutGrow = 1;
  if (state.password) icon(box,state.visible?'hidden':'eye');
  if (state.error) await label(component,state.error,13,400,'a92130');
  return component;
}
async function buttonVariant(parent,name) {
  const button = variant(parent,name,'HORIZONTAL',11);
  button.primaryAxisSizingMode = button.counterAxisSizingMode = 'FIXED';
  button.resizeWithoutConstraints(348,50);
  button.primaryAxisAlignItems = button.counterAxisAlignItems = 'CENTER';
  button.fills=[paint(name==='Disorot'?'0f1c2e':'192b3f')];
  button.cornerRadius=9;
  if (name==='Memproses') button.opacity=.85;
  await label(button,name==='Memproses'?'Memproses...':'Masuk ke Sistem',15,650,'ffffff');
  icon(button,name==='Memproses'?'loading':'arrow','ffffff');
  return button;
}
function variantSet(parts,parent,name) {
  const set = figma.combineAsVariants(parts,parent);
  set.name = name;
  auto(set,'VERTICAL',18);
  set.paddingTop = set.paddingBottom = set.paddingLeft = set.paddingRight = 18;
  set.cornerRadius = 12;
  return set;
}
async function library(parent) {
  const board = frame('Pustaka komponen',parent);
  auto(board,'VERTICAL',18);
  board.paddingTop = board.paddingBottom = board.paddingLeft = board.paddingRight = 24;
  board.fills = [paint('f8fafb')];
  await label(board,'Kolom formulir',20,700,'192b3f');
  const fields = [];
  for (const state of fieldStates) fields.push(await inputVariant(board,state));
  variantSet(fields,board,'GadaiKuy / Kolom');
  await label(board,'Tombol masuk',20,700,'192b3f');
  const buttons = [];
  for (const state of ['Awal','Disorot','Memproses']) buttons.push(await buttonVariant(board,state));
  variantSet(buttons,board,'GadaiKuy / Tombol');
  return board;
}
let working = false;
figma.ui.onmessage = async message => {
  if (!message || message.type!=='import' || working) return;
  working = true;
  let canvas;
  try {
    availableFonts = (await figma.listAvailableFontsAsync()).map(item=>item.fontName);
    const center = figma.viewport.center;
    canvas = frame('GadaiKuy · Desain login');
    auto(canvas,'HORIZONTAL',64);
    const results=[];
    for (const screen of message.screens) results.push(await screenFrom(screen,canvas));
    results.push(await library(canvas));
    canvas.x = center.x-canvas.width/2;
    canvas.y = center.y-canvas.height/2;
    figma.currentPage.selection = results;
    figma.viewport.scrollAndZoomIntoView(results);
    figma.closePlugin('Desain login dan komponen GadaiKuy telah dibuat.');
  } catch (e) {
    if (canvas && !canvas.removed) canvas.remove();
    figma.ui.postMessage({type:'error',detail:'Impor gagal. '+(e.message||String(e))});
    working = false;
  }
};
