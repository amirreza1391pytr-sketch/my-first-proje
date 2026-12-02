/* ==========================================================================
   Study Nest — کاریکاتور دانش‌آموز (SVG) برای پروفایل و صحنلی Seats میز مطالعه
   ========================================================================== */
'use strict';

const Avatar = (() => {
  const SKINS = ['#ffdbb4', '#f1c27d', '#e0ac69', '#c68642', '#8d5524', '#f8d5c2'];
  const HAIR_COLORS = ['#2b2118', '#5a3825', '#a0522d', '#d9a441', '#c0392b', '#6b7280', '#8e44ad'];
  const SHIRTS = ['#6366f1', '#06b6d4', '#10b981', '#f59e0b', '#ef4444', '#a855f7', '#ec4899', '#64748b'];
  const WALLS = ['#312e81', '#0e7490', '#065f46', '#92400e', '#9f1239', '#6b21a8'];
  const DESKS = ['#b45309', '#92400e', '#475569', '#78350f'];
  const HAIR_NAMES = ['کوتاه', 'بلند', 'فر', 'گوجه‌ای', 'کلاه'];

  const clampIdx = (v, n, d) => { v = parseInt(v, 10); return Number.isFinite(v) && v >= 0 && v < n ? v : d; };
  function sanitize(raw) {
    raw = raw || {};
    return {
      skin: clampIdx(raw.skin, 6, 1), hair: clampIdx(raw.hair, 5, 0), hairColor: clampIdx(raw.hairColor, 7, 1),
      shirt: clampIdx(raw.shirt, 8, 0), glasses: raw.glasses ? 1 : 0, phones: raw.phones ? 1 : 0,
      wall: clampIdx(raw.wall, 6, 0), desk: clampIdx(raw.desk, 4, 0), plant: raw.plant === 0 ? 0 : 1, lamp: raw.lamp === 0 ? 0 : 1,
    };
  }

  const shade = (hex, f) => {
    const r = parseInt(hex.slice(1, 3), 16), g = parseInt(hex.slice(3, 5), 16), b = parseInt(hex.slice(5, 7), 16);
    return `#${[r, g, b].map((x) => Math.min(255, Math.round(x * f)).toString(16).padStart(2, '0')).join('')}`;
  };

  function hairBack(style, c) {
    if (style !== 1) return '';
    return `<path d="M108 90 Q104 42 150 42 Q196 42 192 90 L194 148 Q182 154 176 144 L172 98 L128 98 L124 144 Q118 154 106 148Z" fill="${c}"/>`;
  }
  function hairFront(style, c, cap) {
    if (style === 0) return `<path d="M110 84 Q108 44 150 44 Q192 44 190 84 Q178 62 150 60 Q122 62 110 84Z" fill="${c}"/>`;
    if (style === 1) return `<path d="M110 88 Q110 46 150 46 Q190 46 190 88 Q172 60 150 60 Q128 60 110 88Z" fill="${c}"/>`;
    if (style === 2) return [[122, 62], [138, 52], [162, 52], [178, 62], [114, 80], [186, 80], [150, 50]].map(([x, y]) => `<circle cx="${x}" cy="${y}" r="16" fill="${c}"/>`).join('');
    if (style === 3) return `<circle cx="150" cy="36" r="15" fill="${c}"/><path d="M110 84 Q108 44 150 44 Q192 44 190 84 Q178 62 150 60 Q122 62 110 84Z" fill="${c}"/>`;
    return `<path d="M108 82 Q110 42 150 42 Q190 42 192 82Z" fill="${cap}"/><path d="M150 80 H200 Q206 80 206 86 V88 H150Z" fill="${shade(cap, 0.82)}"/>`;
  }

  /** فقط شخصیت (بدون دیوار و میز) — برای صندلی‌های میز مشترک */
  function character(raw, { studying = false, label = '' } = {}) {
    const a = sanitize(raw);
    const skin = SKINS[a.skin], hair = HAIR_COLORS[a.hairColor], shirt = SHIRTS[a.shirt], skinD = shade(skin, 0.92);
    const head = [
      `<circle cx="110" cy="90" r="8" fill="${skin}"/><circle cx="190" cy="90" r="8" fill="${skin}"/>`,
      `<circle cx="150" cy="86" r="40" fill="${skin}"/>`,
      `<circle cx="126" cy="102" r="5.5" fill="#fb7185" opacity=".28"/><circle cx="174" cy="102" r="5.5" fill="#fb7185" opacity=".28"/>`,
      `<circle cx="136" cy="91" r="4" fill="#1f2937"/><circle cx="164" cy="91" r="4" fill="#1f2937"/>`,
      `<circle cx="137.3" cy="89.6" r="1.3" fill="#fff"/><circle cx="165.3" cy="89.6" r="1.3" fill="#fff"/>`,
      `<path d="M128 80 Q136 76 144 80 M156 80 Q164 76 172 80" stroke="${hair}" stroke-width="3" fill="none" stroke-linecap="round"/>`,
      `<path d="M150 94 Q146 102 151 103" stroke="${shade(skin, 0.75)}" stroke-width="2" fill="none" stroke-linecap="round"/>`,
      `<path d="M139 108 Q150 117 161 108" stroke="#7c2d12" stroke-width="3" fill="none" stroke-linecap="round"/>`,
      hairFront(a.hair, hair, shirt),
    ];
    if (a.glasses) head.push('<circle cx="136" cy="91" r="12" fill="#fff" fill-opacity=".25" stroke="#1f2937" stroke-width="3"/><circle cx="164" cy="91" r="12" fill="#fff" fill-opacity=".25" stroke="#1f2937" stroke-width="3"/><path d="M148 91 H152" stroke="#1f2937" stroke-width="3"/>');
    if (a.phones) head.push('<path d="M106 88 Q106 38 150 38 Q194 38 194 88" stroke="#1f2937" stroke-width="5" fill="none"/><rect x="99" y="80" width="14" height="24" rx="7" fill="#1f2937"/><rect x="187" y="80" width="14" height="24" rx="7" fill="#1f2937"/>');
    return `<svg class="avatar-svg ${studying ? 'studying' : ''}" viewBox="40 28 220 150" role="img" aria-label="${U.esc(label)}">
      ${hairBack(a.hair, hair)}
      <path d="M104 200 Q104 140 150 132 Q196 140 196 200Z" fill="${shirt}"/>
      <rect x="141" y="116" width="18" height="22" rx="7" fill="${skinD}"/>
      <g class="head">${head.join('')}</g>
      <path d="M110 152 Q112 170 134 172 M190 152 Q188 170 166 172" stroke="${shirt}" stroke-width="16" fill="none" stroke-linecap="round"/>
      <circle cx="138" cy="164" r="7.5" fill="${skin}"/>
      <g class="hand-r"><circle cx="164" cy="164" r="7.5" fill="${skin}"/><path d="M166 162 L180 146" stroke="#f59e0b" stroke-width="3.5" stroke-linecap="round"/><path d="M178 148 L181 145" stroke="#1f2937" stroke-width="3.5" stroke-linecap="round"/></g>
    </svg>`;
  }

  /** صحنهٔ کامل با دیوار، میز، چراغ و گلدان — برای پیش‌نمایش پروفایل */
  function scene(raw) {
    const a = sanitize(raw);
    const wall = WALLS[a.wall], desk = DESKS[a.desk], deskFront = shade(desk, 0.8);
    const parts = [
      `<svg class="avatar-svg scene" viewBox="0 0 300 220" role="img" aria-label="میز من">`,
      `<rect width="300" height="220" fill="${wall}"/>`,
      `<rect y="180" width="300" height="40" fill="${shade(wall, 0.6)}"/>`,
      `<rect x="26" y="26" width="54" height="42" rx="4" fill="#fff" fill-opacity=".9" stroke="${shade(wall, 1.4)}" stroke-width="3"/><path d="M32 62 L47 44 L57 56 L65 48 L74 62Z" fill="#86efac"/><circle cx="67" cy="37" r="4" fill="#fbbf24"/>`,
      `<rect x="200" y="30" width="72" height="30" rx="6" fill="rgba(255,255,255,.1)" stroke="rgba(255,255,255,.2)"/><text x="236" y="50" text-anchor="middle" font-size="12" fill="rgba(255,255,255,.8)">📚 Study Nest</text>`,
    ];
    // شخصیت را داخل صحنه قرار بده (بدون تگ svg اضافه)
    const inner = character(a).replace(/^<svg[^>]*>/, '').replace(/<\/svg>$/, '');
    parts.push(inner);
    parts.push(`<rect x="34" y="168" width="232" height="11" rx="4" fill="${desk}"/><rect x="42" y="179" width="216" height="41" fill="${deskFront}"/><rect x="130" y="190" width="40" height="5" rx="2.5" fill="${shade(desk, 0.62)}"/>`);
    parts.push('<rect x="118" y="158" width="31" height="10" rx="1.5" fill="#fff" stroke="#94a3b8"/><rect x="151" y="158" width="31" height="10" rx="1.5" fill="#fff" stroke="#94a3b8"/><path d="M123 162 H144 M156 162 H177" stroke="#cbd5e1" stroke-width="1.5"/>');
    if (a.lamp) parts.push('<ellipse class="glow" cx="92" cy="152" rx="44" ry="24" fill="#fde68a" opacity=".35"/><rect x="50" y="162" width="28" height="6" rx="3" fill="#334155"/><path d="M64 162 L64 140 L82 128" stroke="#334155" stroke-width="4" fill="none" stroke-linecap="round"/><path d="M74 124 L98 122 L90 138 L72 136Z" fill="#fbbf24"/>');
    if (a.plant) parts.push('<path d="M228 168 L233 150 L253 150 L258 168Z" fill="#c2410c"/><ellipse cx="236" cy="138" rx="6" ry="14" transform="rotate(-25 236 138)" fill="#16a34a"/><ellipse cx="243" cy="134" rx="6" ry="15" fill="#22c55e"/><ellipse cx="251" cy="139" rx="6" ry="14" transform="rotate(25 251 139)" fill="#15803d"/>');
    parts.push('</svg>');
    return parts.join('');
  }

  /** آواتار کوچک دایره‌ای (برای جدول‌ها و چت) */
  function chip(raw, size = 40, name = '') {
    const a = sanitize(raw);
    const shirt = SHIRTS[a.shirt], skin = SKINS[a.skin], hair = HAIR_COLORS[a.hairColor];
    const initials = U.esc((name || '?').trim().slice(0, 1));
    return `<span class="avatar-chip" style="width:${size}px;height:${size}px;background:linear-gradient(135deg,${shirt},${shade(shirt, 0.6)})">
      <svg viewBox="90 40 120 110" aria-hidden="true"><circle cx="150" cy="86" r="38" fill="${skin}"/>${hairFront(a.hair, hair, shirt)}<path d="M104 160 Q104 120 150 112 Q196 120 196 160Z" fill="${shirt}"/><circle cx="136" cy="91" r="4" fill="#1f2937"/><circle cx="164" cy="91" r="4" fill="#1f2937"/><path d="M139 108 Q150 116 161 108" stroke="#7c2d12" stroke-width="3" fill="none" stroke-linecap="round"/>${a.glasses ? '<circle cx="136" cy="91" r="11" fill="none" stroke="#1f2937" stroke-width="3"/><circle cx="164" cy="91" r="11" fill="none" stroke="#1f2937" stroke-width="3"/>' : ''}</svg>
      <b class="avatar-initial">${initials}</b></span>`;
  }

  return { SKINS, HAIR_COLORS, SHIRTS, WALLS, DESKS, HAIR_NAMES, sanitize, character, scene, chip, shade };
})();
