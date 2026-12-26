'use client';

import { useState } from 'react';
import { useHydrated, useSite, whatsappLink } from '@/lib/site';

const money = (value) => `${Math.round(value)} ₼`;

function Stepper({ value, onChange, min = 0, label }) {
  const set = (next) => onChange(Math.max(min, next || min));
  return (
    <div className="stepper">
      <button type="button" onClick={() => set(value - 1)} aria-label={`${label}: azalt`}>−</button>
      <input type="number" min={min} value={value} aria-label={label} onChange={(e) => set(parseInt(e.target.value))} />
      <button type="button" onClick={() => set(value + 1)} aria-label={`${label}: artır`}>+</button>
    </div>
  );
}

function hourlyLines({ packages, otherHour, supplies }, { hours, workers, companySupplies }) {
  const perWorker = packages.find((p) => p.hours === hours)?.price ?? otherHour * hours;
  return [
    { label: `Müddət: ${hours} saat × ${workers} xadimə`, value: perWorker * workers },
    companySupplies
      ? { label: `Təmizlik vasitələri şirkətdən (×${workers})`, value: supplies * workers }
      : { label: 'Təmizlik vasitələri müştəridən', value: 0 },
  ];
}

function areaLines(prices, { sqm, rooms, bathrooms, windows }) {
  const area = parseFloat(sqm) || 0;
  return [
    area > 0 && { label: `Sahə ${area} m²`, value: area * prices.perSqm },
    rooms > 0 && { label: `Otaq × ${rooms}`, value: rooms * prices.perRoom },
    bathrooms > 0 && { label: `Sanuzel × ${bathrooms}`, value: bathrooms * prices.perBathroom },
    windows > 0 && { label: `Pəncərə × ${windows}`, value: windows * prices.perWindow },
  ].filter(Boolean);
}

function furnitureLines(items, counts) {
  return items
    .filter((item) => counts[item.name] > 0)
    .map((item) => ({ label: `${item.name} × ${counts[item.name]}`, value: counts[item.name] * item.price }));
}

export default function Calculator({ service }) {
  const site = useSite();
  const { hourly, furniture } = site;
  const type = service.calc;

  const [area, setArea] = useState({ sqm: '', rooms: 0, bathrooms: 0, windows: 0 });
  const [counts, setCounts] = useState({});
  const [shiftChanges, setShift] = useState({});
  const shift = { hours: hourly.packages[0].hours, workers: 1, companySupplies: false, ...shiftChanges };

  // Müştərinin öz vaxtı ilə bu gün, YYYY-MM-DD
  const today = useHydrated() ? new Date().toLocaleDateString('sv') : '';
  const [orderInfo, setOrderInfo] = useState({
    name: '',
    surname: '',
    phone: '',
    address: '',
    date: '',
    time: '10:00'
  });

  const date = orderInfo.date || today;
  const [validated, setValidated] = useState(false);

  const lines =
    type === 'hourly' ? hourlyLines(hourly, shift)
    : type === 'furniture' ? furnitureLines(furniture.items, counts)
    : areaLines(service.prices, area);
  const sum = lines.reduce((acc, line) => acc + line.value, 0);
  const minimum = { hourly: 0, furniture: furniture.minimum, area: service.prices?.minimum }[type];
  const total = sum > 0 ? Math.max(sum, minimum) : 0;

  const handleOrderChange = (e) => {
    setOrderInfo(prev => ({ ...prev, [e.target.name]: e.target.value }));
  };

  const handleConfirmOrder = () => {
    setValidated(true);
    const { name, surname, phone, address, time } = orderInfo;

    if (!name.trim() || !surname.trim() || !phone.trim() || !address.trim() || !date || !time) {
      alert('Zəhmət olmasa, sifariş məlumatlarını tam doldurun.');
      return;
    }

    if (total <= 0) {
      alert('Zəhmət olmasa, təmizlik parametrlərini seçin.');
      return;
    }

    const [y, m, d] = date.split('-');
    const messageLines = [
      '*YENİ SİFARİŞ — Cleaning Express Service*',
      '',
      `*Xidmət:* ${service.title}`,
      '',
      '*Hesablama detalları:*',
      ...lines.map(l => `• ${l.label} — ${money(l.value)}`),
      '',
      `*Yekun qiymət:* ${money(total)}`,
      '',
      '*Müştəri məlumatları:*',
      `• Ad Soyad: ${name.trim()} ${surname.trim()}`,
      `• Əlaqə nömrəsi: ${phone.trim()}`,
      `• Ünvan: ${address.trim()}`,
      `• Tarix: ${d}.${m}.${y}`,
      `• Vaxt: ${time}`
    ];

    window.open(whatsappLink(site, messageLines.join('\n')), '_blank', 'noopener,noreferrer');
  };

  return (
    <div className="calc glass">
      {/* Inputs Section */}
      <div className="calc-inputs">
        {type === 'hourly' && (
          <>
            <h3>Saat, xadimə sayı və vasitələri seçin</h3>
            <div className="hourly-calc-box">
              <div className="field">
                <label>Təmizlik müddəti (saat)</label>
                <div className="hourly-options">
                  {hourly.packages.map(({ hours, price }) => (
                    <button
                      key={hours}
                      type="button"
                      onClick={() => setShift({ ...shift, hours })}
                      className={`hourly-option-btn ${shift.hours === hours ? 'is-active' : ''}`}
                    >
                      <span className="hourly-opt-title">⏱️ {hours} saat</span>
                      <span className="hourly-opt-sub">{price} ₼ / xadimə</span>
                    </button>
                  ))}
                </div>
              </div>

              <div className="row2">
                <div className="field">
                  <label>Saat sayı</label>
                  <Stepper label="Saat sayı" min={1} value={shift.hours} onChange={(hours) => setShift({ ...shift, hours })} />
                </div>
                <div className="field">
                  <label>Xadimə sayı</label>
                  <Stepper label="Xadimə sayı" min={1} value={shift.workers} onChange={(workers) => setShift({ ...shift, workers })} />
                </div>
              </div>

              <div className="field">
                <label>Təmizlik vasitələri</label>
                <div className="hourly-supplies-grid">
                  <button
                    type="button"
                    onClick={() => setShift({ ...shift, companySupplies: false })}
                    className={`hourly-supply-btn ${shift.companySupplies ? '' : 'is-active'}`}
                  >
                    <div className="hourly-supply-head">
                      <span>🏠 Təmizlik vasitələri müştəridən</span>
                      <span className="hourly-supply-badge">+0 ₼</span>
                    </div>
                    <p>Təmizlik vasitələri və ləvazimatlar müştəri tərəfindən təmin olunur</p>
                  </button>
                  <button
                    type="button"
                    onClick={() => setShift({ ...shift, companySupplies: true })}
                    className={`hourly-supply-btn ${shift.companySupplies ? 'is-active' : ''}`}
                  >
                    <div className="hourly-supply-head">
                      <span>🧴 Təmizlik vasitələri şirkətdən</span>
                      <span className="hourly-supply-badge">+{hourly.supplies} ₼ / xadimə</span>
                    </div>
                    <p>Peşəkar təmizlik vasitələri və bezlər şirkətimiz tərəfindən gətirilir</p>
                  </button>
                </div>
              </div>
            </div>
          </>
        )}

        {type === 'furniture' && (
          <>
            <h3>Əşyaları seç və sayını yaz</h3>
            <div className="space-y-3 mt-4">
              {furniture.items.map((item) => (
                <div key={item.name} className={`furn ${counts[item.name] > 0 ? 'active' : ''}`}>
                  <div className="furn-name">
                    <span>{item.icon} {item.name}</span>
                    <small>{item.price} ₼ / ədəd</small>
                  </div>
                  <Stepper
                    label={item.name}
                    value={counts[item.name] ?? 0}
                    onChange={(count) => setCounts({ ...counts, [item.name]: count })}
                  />
                </div>
              ))}
            </div>
          </>
        )}

        {type === 'area' && (
          <>
            <h3>Parametrləri daxil et</h3>
            <div className="space-y-4 mt-4">
              <div className="field">
                <label htmlFor="c-sqm">Ümumi sahə (m²)</label>
                <input
                  id="c-sqm"
                  type="number"
                  min="0"
                  value={area.sqm}
                  onChange={(e) => setArea({ ...area, sqm: e.target.value })}
                  placeholder="məs. 80"
                  inputMode="decimal"
                />
              </div>
              <div className="row2">
                <div className="field">
                  <label>Otaq sayı</label>
                  <Stepper label="Otaq sayı" value={area.rooms} onChange={(rooms) => setArea({ ...area, rooms })} />
                </div>
                <div className="field">
                  <label>Sanuzel sayı</label>
                  <Stepper label="Sanuzel sayı" value={area.bathrooms} onChange={(bathrooms) => setArea({ ...area, bathrooms })} />
                </div>
              </div>
              <div className="field">
                <label>Pəncərə sayı</label>
                <Stepper label="Pəncərə sayı" value={area.windows} onChange={(windows) => setArea({ ...area, windows })} />
              </div>
            </div>
          </>
        )}
      </div>

      {/* Summary Aside */}
      <aside className="summary" aria-live="polite">
        <h3>Hesablama</h3>
        <ul id="sum-list">
          {lines.length > 0 ? (
            lines.map((l, i) => (
              <li key={i}>
                <span>{l.label}</span>
                <span>{money(l.value)}</span>
              </li>
            ))
          ) : (
            <li className="empty">Hesablamaq üçün parametrləri daxil edin</li>
          )}
        </ul>

        <div className="total">
          <span>Yekun qiymət:</span>
          <strong id="sum-total">{money(total)}</strong>
        </div>
      </aside>

      {/* Order Info Form */}
      <div className="order">
        <h3>Sifariş məlumatları</h3>
        <div className="order-grid">
          <div className="field">
            <label htmlFor="f-name">Ad</label>
            <input
              id="f-name"
              name="name"
              value={orderInfo.name}
              onChange={handleOrderChange}
              required
              placeholder="Adınız"
              className={validated && !orderInfo.name.trim() ? 'err' : ''}
            />
          </div>

          <div className="field">
            <label htmlFor="f-surname">Soyad</label>
            <input
              id="f-surname"
              name="surname"
              value={orderInfo.surname}
              onChange={handleOrderChange}
              required
              placeholder="Soyadınız"
              className={validated && !orderInfo.surname.trim() ? 'err' : ''}
            />
          </div>

          <div className="field">
            <label htmlFor="f-phone">Əlaqə nömrəsi</label>
            <input
              id="f-phone"
              name="phone"
              type="tel"
              value={orderInfo.phone}
              onChange={handleOrderChange}
              required
              placeholder="055 000 00 00"
              className={validated && !orderInfo.phone.trim() ? 'err' : ''}
            />
          </div>

          <div className="field wide">
            <label htmlFor="f-address">Ünvan</label>
            <input
              id="f-address"
              name="address"
              value={orderInfo.address}
              onChange={handleOrderChange}
              required
              placeholder="Rayon, küçə, bina, mənzil"
              className={validated && !orderInfo.address.trim() ? 'err' : ''}
            />
          </div>

          <div className="field">
            <label htmlFor="f-date">Tarix</label>
            <input
              id="f-date"
              name="date"
              type="date"
              min={today}
              value={date}
              onChange={handleOrderChange}
              required
              className={validated && !date ? 'err' : ''}
            />
          </div>

          <div className="field">
            <label htmlFor="f-time">Vaxt</label>
            <input
              id="f-time"
              name="time"
              type="time"
              value={orderInfo.time}
              onChange={handleOrderChange}
              required
              className={validated && !orderInfo.time ? 'err' : ''}
            />
          </div>
        </div>

        <button
          className="btn btn-wa btn-block"
          type="button"
          onClick={handleConfirmOrder}
          disabled={total <= 0}
        >
          Sifarişi təsdiqlə (WhatsApp)
        </button>
        <p className="note">Düyməyə basanda bütün məlumatlar WhatsApp-da hazır mesaj kimi açılacaq.</p>
      </div>
    </div>
  );
}
