const MAX_FILE_BYTES = 20 * 1024 * 1024;
const MAX_UPLOAD_BYTES = 1.8 * 1024 * 1024;
const ICONS = [...'🏠🧹🧽🧴🛋️🛏️🪑💺🧱🏢🏬🍽️💼🪟🚿🚽🧺🚗⏱️✨👥🌿🛡️⚡⭐✅📞💧'.matchAll(/\p{Emoji}\u{FE0F}?/gu)].map(([icon]) => icon);

const notice = document.getElementById('notice');
const images = new Map(); // fayl sahəsi → çevrilmiş şəkil
let changed = false;

function show(text, error = true) {
  notice.textContent = text;
  notice.className = `notice ${error ? 'error' : ''}`;
  notice.hidden = !text;
  if (text) notice.scrollIntoView({ block: 'center', behavior: 'smooth' });
}

/* ---- Şəkillər ---- */

async function renderPdf(file, side) {
  const pdfjs = await import('./vendor/pdf.min.js');
  pdfjs.GlobalWorkerOptions.workerSrc = new URL('./vendor/pdf.worker.min.js', import.meta.url).href;
  const task = pdfjs.getDocument({ data: await file.arrayBuffer() });
  try {
    const pdf = await task.promise;
    const page = await pdf.getPage(1);
    const base = page.getViewport({ scale: 1 });
    const viewport = page.getViewport({ scale: side / Math.max(base.width, base.height) });
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(viewport.width);
    canvas.height = Math.round(viewport.height);
    await page.render({ canvas, viewport }).promise;
    return { source: canvas, pages: pdf.numPages };
  } finally {
    await task.destroy();
  }
}

// Şəkli və ya PDF-in birinci səhifəsini sayt üçün kiçildir və JPEG/PNG-yə çevirir.
async function convert(file, format, side) {
  const { source, pages } =
    file.type === 'application/pdf'
      ? await renderPdf(file, side)
      : { source: await createImageBitmap(file), pages: 1 };
  const scale = Math.min(1, side / Math.max(source.width, source.height));
  const canvas = document.createElement('canvas');
  canvas.width = Math.max(1, Math.round(source.width * scale));
  canvas.height = Math.max(1, Math.round(source.height * scale));
  const context = canvas.getContext('2d');
  if (format === 'jpeg') {
    context.fillStyle = '#fff';
    context.fillRect(0, 0, canvas.width, canvas.height);
  }
  context.imageSmoothingQuality = 'high';
  context.drawImage(source, 0, 0, canvas.width, canvas.height);
  for (const quality of [0.82, 0.65, 0.45]) {
    const blob = await new Promise((resolve) => canvas.toBlob(resolve, `image/${format}`, quality));
    if (blob && blob.size <= MAX_UPLOAD_BYTES) return { blob, pages };
  }
  throw new Error('Şəkil çevrilmədi');
}

async function pickImage(input) {
  const file = input.files[0];
  if (!file) return;
  const drop = input.closest('.drop');
  const preview = drop.querySelector('img');
  images.delete(input);
  show('');
  if (!input.accept.split(',').includes(file.type)) return show('Bu fayl növü olmur. Şəkil faylı seçin.');
  if (file.size > MAX_FILE_BYTES) return show('Fayl çox böyükdür. Ən çoxu 20 MB ola bilər.');

  // Çevrilmə bitənə qədər forma göndərilmir (submit Promise-i gözləyir).
  const job = convert(file, input.dataset.format, Number(input.dataset.side));
  images.set(input, job);
  drop.classList.add('busy');
  try {
    const { blob, pages } = await job;
    if (images.get(input) !== job) return;
    preview.src = URL.createObjectURL(blob);
    preview.hidden = false;
    if (pages > 1) show(`PDF ${pages} səhifədir. Saytda yalnız birinci səhifə göstəriləcək.`, false);
  } catch (error) {
    console.error(error);
    if (images.get(input) !== job) return;
    images.delete(input);
    show('Fayl oxunmadı. Zədəli və ya şifrəli olmadığını yoxlayın.');
  } finally {
    if (images.get(input) === job || !images.has(input)) drop.classList.remove('busy');
  }
}

/* ---- Sətirlər (əşyalar, paketlər, addımlar) ---- */

function changeRow(button) {
  const list = button.closest('[data-rows]').querySelector('ol');
  const row = button.closest('li');
  const action = button.dataset.row;
  if (action === 'add') {
    const template = document.createElement('template');
    template.innerHTML = list.parentElement.querySelector('template').innerHTML.replaceAll('[NEW]', `[n${Date.now()}]`);
    list.append(template.content);
    addIconPickers(list.lastElementChild);
    list.lastElementChild.querySelector('input:not([data-icon])').focus();
  } else if (action === 'remove') {
    if (list.children.length > 1) row.remove();
    else show('Ən azı bir sətir qalmalıdır.');
  } else if (action === 'up') {
    row.previousElementSibling?.before(row);
  } else {
    row.nextElementSibling?.after(row);
  }
  changed = true;
}

/* ---- İkon seçimi ---- */

function addIconPickers(root) {
  root.querySelectorAll('.type-icon input').forEach((input) => {
    input.dataset.icon = '';
    const picker = document.createElement('details');
    picker.className = 'icons';
    picker.innerHTML = '<summary>İkon seç</summary><div></div>';
    ICONS.forEach((icon) => {
      const button = document.createElement('button');
      button.type = 'button';
      button.textContent = icon;
      button.addEventListener('click', () => {
        input.value = icon;
        picker.open = false;
        changed = true;
      });
      picker.lastElementChild.append(button);
    });
    input.closest('label').after(picker);
    const wrap = document.createElement('div');
    wrap.className = 'icon-field';
    picker.before(wrap);
    wrap.append(input.closest('label'), picker);
  });
}

/* ---- Bloq mətni ---- */

document.querySelectorAll('[data-editor]').forEach((editor) => {
  const text = editor.querySelector('.text');
  document.execCommand('defaultParagraphSeparator', false, 'p');
  editor.querySelector('.tools').addEventListener('mousedown', (event) => event.preventDefault()); // seçim itməsin
  editor.querySelector('.tools').addEventListener('click', (event) => {
    const { format, command } = event.target.closest('button')?.dataset ?? {};
    text.focus();
    if (format) document.execCommand('formatBlock', false, format);
    if (command === 'createLink') {
      const link = prompt('Linki yapışdırın (boş qoysanız, link silinir):', 'https://');
      if (link === null) return;
      document.execCommand(link.trim() && link.trim() !== 'https://' ? 'createLink' : 'unlink', false, link.trim());
    } else if (command) {
      document.execCommand(command);
    }
  });
  text.addEventListener('input', () => (changed = true));
});

/* ---- Yadda saxlama ---- */

async function save(form) {
  const button = form.querySelector('.save button');
  const label = button.textContent;
  button.disabled = true;
  button.textContent = 'Yadda saxlanılır...';
  try {
    form.querySelectorAll('[data-editor]').forEach((editor) => {
      editor.querySelector('textarea').value = editor.querySelector('.text').innerHTML;
    });
    const body = new FormData(form);
    for (const [input, job] of images) {
      if (form.contains(input)) body.set(input.dataset.image, (await job).blob, 'image');
    }
    const response = await fetch('./', { method: 'POST', body, headers: { 'X-Panel': 'fetch' } });
    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    const result = await response.json();
    if (!result.error) {
      changed = false;
      location.href = result.next;
      return;
    }
    show(result.text);
  } catch (error) {
    console.error(error);
    show('Yadda saxlanılmadı. İnternet bağlantısını yoxlayıb yenidən cəhd edin.');
  }
  button.disabled = false;
  button.textContent = label;
}

addIconPickers(document);

document.addEventListener('submit', (event) => {
  if (event.target.matches('[data-save]')) {
    event.preventDefault();
    save(event.target);
  } else if (event.submitter?.dataset.confirm && !confirm(event.submitter.dataset.confirm)) {
    event.preventDefault();
  }
});
document.addEventListener('click', (event) => {
  const button = event.target.closest('button[data-row]');
  if (button) changeRow(button);
});
document.addEventListener('change', (event) => {
  if (event.target.matches('[data-image]')) pickImage(event.target);
  if (event.target.closest('[data-save]')) changed = true;
});
window.addEventListener('beforeunload', (event) => {
  if (changed) event.preventDefault();
});

// Uzun yazı yazılanda giriş vaxtı bitməsin
setInterval(() => fetch('./').catch(() => {}), 5 * 60 * 1000);
