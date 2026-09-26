'use strict';
const sidebar = document.querySelector('#sidebar');
const smallScreen = window.matchMedia('(max-width:850px)');
function syncMenu() { if(sidebar) sidebar.inert = smallScreen.matches && !document.body.classList.contains('menu-open'); }
smallScreen.addEventListener('change', syncMenu); syncMenu();
document.querySelector('[data-menu]')?.addEventListener('click', function () {
  const open = document.body.classList.toggle('menu-open');
  this.setAttribute('aria-expanded', String(open));
  syncMenu();
  if (open) sidebar.querySelector('a')?.focus();
});
function closeMenu() { const wasOpen = document.body.classList.contains('menu-open'); document.body.classList.remove('menu-open'); document.querySelector('[data-menu]')?.setAttribute('aria-expanded','false'); syncMenu(); if(wasOpen) document.querySelector('[data-menu]')?.focus(); }
document.querySelector('[data-close-menu]')?.addEventListener('click', closeMenu);
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeMenu(); });
document.querySelectorAll('[data-dismiss]').forEach(button => button.addEventListener('click', () => button.closest('.toast').remove()));
document.querySelectorAll('[data-toggle-password]').forEach(button => button.addEventListener('click', () => {
  const field = button.parentElement.querySelector('input');
  const show = field.type === 'password'; field.type = show ? 'text' : 'password';
  button.setAttribute('aria-pressed', String(show)); button.setAttribute('aria-label', show ? 'ซ่อนรหัสผ่าน' : 'แสดงรหัสผ่าน');
}));
const locationField = document.querySelector('#location-select');
const equipmentField = document.querySelector('#equipment-select');
if (locationField && equipmentField) {
  const equipmentOptions = Array.from(equipmentField.options).slice(1).map(option => option.cloneNode(true));
  function filterEquipment() {
    const selected = equipmentField.value;
    equipmentField.replaceChildren(new Option('เลือกอุปกรณ์',''));
    equipmentOptions.filter(option => option.dataset.location === locationField.value).forEach(option => equipmentField.add(option.cloneNode(true)));
    equipmentField.value = Array.from(equipmentField.options).some(option => option.value === selected) ? selected : '';
    equipmentField.disabled = !locationField.value;
  }
  locationField.addEventListener('change', filterEquipment); filterEquipment();
}
const photos = document.querySelector('#photos');
const zone = document.querySelector('#upload-zone');
const preview = document.querySelector('#photo-preview');
const feedback = document.querySelector('#upload-feedback');
let objectUrls = [];
function previewPhotos() {
  objectUrls.forEach(URL.revokeObjectURL); objectUrls = []; preview.replaceChildren();
  const files = Array.from(photos.files);
  const existing = document.querySelectorAll('.existing-photos label').length;
  const removed = document.querySelectorAll('.existing-photos input:checked').length;
  let error = '';
  if (files.length + existing - removed > 5) error = 'เก็บรูปได้สูงสุด 5 รูป กรุณาเลือกรูปใหม่หรือลบรูปเดิม';
  if (files.some(file => file.size > 5 * 1024 * 1024)) error = 'รูปแต่ละไฟล์ต้องไม่เกิน 5 MB';
  if (files.some(file => !['image/jpeg','image/png','image/webp'].includes(file.type))) error = 'รับเฉพาะ JPEG, PNG และ WebP';
  photos.setCustomValidity(error); feedback.textContent = error || (files.length ? `เลือกรูปใหม่ ${files.length} รูป · ระบบจะตรวจสอบรูปอีกครั้งก่อนบันทึก` : '');
  if (error) return;
  files.forEach(file => {
    const figure = document.createElement('figure'); const image = document.createElement('img'); const caption = document.createElement('figcaption');
    const source = URL.createObjectURL(file); objectUrls.push(source); image.src = source; image.alt = file.name; caption.textContent = file.name;
    figure.append(image, caption); preview.append(figure);
  });
}
if (photos) {
  photos.addEventListener('change', previewPhotos);
  document.querySelectorAll('.existing-photos input').forEach(input => input.addEventListener('change', previewPhotos));
  ['dragenter','dragover'].forEach(type => zone.addEventListener(type,e => { e.preventDefault(); zone.classList.add('dragover'); }));
  ['dragleave','drop'].forEach(type => zone.addEventListener(type,e => { e.preventDefault(); zone.classList.remove('dragover'); }));
  zone.addEventListener('drop',e => { if (e.dataTransfer?.files) { photos.files = e.dataTransfer.files; previewPhotos(); } });
}
const confirmDialog = document.querySelector('#confirm-dialog'); let pendingForm = null;
document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', e => {
  if (form.dataset.confirmed === 'true') return;
  e.preventDefault(); pendingForm = form; confirmDialog.showModal();
}));
document.querySelector('[data-cancel-dialog]')?.addEventListener('click', () => { confirmDialog.close(); pendingForm = null; });
document.querySelector('[data-confirm-dialog]')?.addEventListener('click', () => { if (pendingForm) { pendingForm.dataset.confirmed = 'true'; confirmDialog.close(); pendingForm.requestSubmit(); } });
const imageDialog = document.querySelector('#image-dialog');
document.querySelectorAll('[data-lightbox]').forEach(link => link.addEventListener('click', e => {
  e.preventDefault(); imageDialog.querySelector('img').src = link.href; imageDialog.querySelector('img').alt = link.querySelector('img').alt; imageDialog.showModal();
}));
document.querySelector('[data-close-image]')?.addEventListener('click', () => imageDialog.close());
const statusField = document.querySelector('#status-select'); const resultField = document.querySelector('#repair-result');
function validateResult() { if (resultField) { resultField.required = ['resolved','cancelled'].includes(statusField.value); resultField.minLength = resultField.required ? 5 : 0; } }
statusField?.addEventListener('change', validateResult); validateResult();
document.querySelectorAll('form').forEach(form => form.addEventListener('submit', e => {
  if (e.defaultPrevented) return;
  const button = e.submitter || form.querySelector('button:not([type=button])');
  if (button && form.method.toLowerCase() === 'post') { button.disabled = true; button.setAttribute('aria-busy','true'); }
}));
window.addEventListener('pageshow', () => document.querySelectorAll('button[aria-busy]').forEach(button => { button.disabled = false; button.removeAttribute('aria-busy'); }));
