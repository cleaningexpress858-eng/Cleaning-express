const MAX_FILE_BYTES = 20 * 1024 * 1024;
const MAX_SIDE = 1600;

const $ = (id) => document.getElementById(id);
const form = $('upload');
const fileInput = $('file');
const submit = $('submit');
const preview = $('preview');
const hint = $('hint');
const notice = $('notice');
const hintText = hint.innerHTML;

let jpeg = null;
let pick = 0;

function show(text, error = true) {
  notice.textContent = text;
  notice.className = `notice ${error ? 'error' : ''}`;
  notice.hidden = !text;
}

async function renderPdf(file) {
  const pdfjs = await import('./vendor/pdf.min.js');
  pdfjs.GlobalWorkerOptions.workerSrc = new URL('./vendor/pdf.worker.min.js', import.meta.url).href;
  const task = pdfjs.getDocument({ data: await file.arrayBuffer() });
  try {
    const pdf = await task.promise;
    const page = await pdf.getPage(1);
    const base = page.getViewport({ scale: 1 });
    const viewport = page.getViewport({ scale: MAX_SIDE / Math.max(base.width, base.height) });
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(viewport.width);
    canvas.height = Math.round(viewport.height);
    await page.render({ canvas, viewport }).promise;
    return { source: canvas, pages: pdf.numPages };
  } finally {
    await task.destroy();
  }
}

// Şəkli və ya PDF-in birinci səhifəsini sayt üçün JPEG-ə çevirir.
async function toJpeg(file) {
  const { source, pages } =
    file.type === 'application/pdf'
      ? await renderPdf(file)
      : { source: await createImageBitmap(file), pages: 1 };
  const scale = Math.min(1, MAX_SIDE / Math.max(source.width, source.height));
  const canvas = document.createElement('canvas');
  canvas.width = Math.max(1, Math.round(source.width * scale));
  canvas.height = Math.max(1, Math.round(source.height * scale));
  const context = canvas.getContext('2d');
  context.fillStyle = '#fff';
  context.fillRect(0, 0, canvas.width, canvas.height);
  context.imageSmoothingQuality = 'high';
  context.drawImage(source, 0, 0, canvas.width, canvas.height);
  const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.82));
  if (!blob) throw new Error('JPEG yaradılmadı');
  return { blob, pages };
}

fileInput.addEventListener('change', async () => {
  const file = fileInput.files[0];
  if (!file) return;
  const current = ++pick;
  jpeg = null;
  submit.disabled = true;
  preview.hidden = true;
  hint.hidden = false;
  hint.innerHTML = hintText;
  show('');

  if (!fileInput.accept.split(',').includes(file.type)) {
    show('Yalnız JPG, PNG, WEBP və ya PDF faylı seçin.');
    return;
  }
  if (file.size > MAX_FILE_BYTES) {
    show('Fayl çox böyükdür. Ən çoxu 20 MB ola bilər.');
    return;
  }

  hint.textContent = 'Fayl hazırlanır...';
  try {
    const result = await toJpeg(file);
    if (current !== pick) return;
    jpeg = result.blob;
    preview.src = URL.createObjectURL(jpeg);
    preview.hidden = false;
    hint.hidden = true;
    submit.disabled = false;
    if (result.pages > 1) {
      show(`PDF ${result.pages} səhifədir. Saytda yalnız birinci səhifə göstəriləcək.`, false);
    }
  } catch (error) {
    console.error(error);
    if (current !== pick) return;
    hint.innerHTML = hintText;
    show('Fayl oxunmadı. Zədəli və ya şifrəli olmadığını yoxlayın.');
  }
});

form.addEventListener('submit', async (event) => {
  event.preventDefault();
  if (!jpeg) return;
  const body = new FormData(form);
  body.set('image', jpeg, 'letter.jpg');
  submit.disabled = true;
  submit.textContent = 'Yüklənir...';
  try {
    const response = await fetch('./', { method: 'POST', body, redirect: 'manual' });
    if (response.type !== 'opaqueredirect') throw new Error(`HTTP ${response.status}`);
    location.reload(); // nəticə mesajını server göstərir
  } catch (error) {
    console.error(error);
    show('Məktub yüklənmədi. İnternet bağlantısını yoxlayıb yenidən cəhd edin.');
    submit.disabled = false;
    submit.textContent = 'Məktubu yüklə';
  }
});

document.querySelectorAll('form[data-confirm]').forEach((element) => {
  element.addEventListener('submit', (event) => {
    if (!confirm(element.dataset.confirm)) event.preventDefault();
  });
});
