/* ==========================================================================
   Study Nest — تنظیمات: پیش‌نمایش عکس پروفایل پیش از آپلود
   ========================================================================== */
'use strict';
(function (SN) {
  const inp = document.getElementById('avatarFile'); if (!inp) return;
  inp.addEventListener('change', () => {
    const f = inp.files && inp.files[0]; if (!f) return;
    if (f.size > 2 * 1024 * 1024) { SN.toast('حجم عکس بیشتر از ۲ مگابایت است.', 'error'); inp.value = ''; return; }
    const url = URL.createObjectURL(f);
    const img = new Image(); img.onload = () => { const slot = document.querySelector('.avatar-preview'); slot.innerHTML = ''; slot.appendChild(img); img.className = 'avatar'; img.style.width = '120px'; img.style.height = '120px'; img.style.objectFit = 'cover'; URL.revokeObjectURL(url); };
    img.src = url;
  });
})(window.SN);
