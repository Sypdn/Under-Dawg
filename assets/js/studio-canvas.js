/**
 * Underdawg Kaos Studio - Interactive 3D-Enhanced T-Shirt Mockup Canvas Engine
 */
document.addEventListener('DOMContentLoaded', () => {
  const canvas = document.getElementById('tshirtCanvas');
  const configNode = document.getElementById('studioConfig');
  if (!canvas || !configNode) return;

  const ctx = canvas.getContext('2d');
  const config = JSON.parse(configNode.textContent || '{}');
  const productsMap = {};
  (config.products || []).forEach((p) => {
    productsMap[Number(p.id)] = p;
  });

  const state = {
    productId: Number(config.defaultProductId || 1),
    basePrice: Number(config.defaultBasePrice || 68000),
    shirtColor: config.defaultColor || '#181715',
    shirtSize: 'L',
    printSide: 'front',
    printMethod: 'DTF',
    printSize: 'A4',
    quantity: 1,
    inspect3D: false,
    layersBySide: {
      front: [
        {
          id: 'layer_init_1',
          type: 'text',
          text: 'UNDERDAWG',
          font: 'sans-serif',
          size: 32,
          color: '#FAF8F4',
          x: 250,
          y: 215,
          scale: 1,
          rotation: 0,
        },
      ],
      back: [],
    },
    selectedLayerId: 'layer_init_1',
    dragging: false,
    dragOffsetX: 0,
    dragOffsetY: 0,
  };

  // Printable area bounding boxes on 500x560 canvas
  const printAreas = {
    DADA: { x: 270, y: 165, w: 72, h: 72, label: 'Logo Dada (10x10 cm)' },
    A4: { x: 185, y: 160, w: 130, h: 175, label: 'Area A4 (21x29 cm)' },
    A3: { x: 165, y: 150, w: 170, h: 225, label: 'Area A3 (29x42 cm)' },
    DUO: { x: 185, y: 160, w: 130, h: 175, label: 'Depan + Belakang' },
  };

  const els = {
    productSelect: document.getElementById('studioProduct'),
    fabricMeta: document.getElementById('studioFabricMeta'),
    shirtSizeSelect: document.getElementById('studioShirtSize'),
    printMethodSelect: document.getElementById('studioPrintMethod'),
    printSizeSelect: document.getElementById('studioPrintSize'),
    qtyInput: document.getElementById('studioQty'),
    sideButtons: document.querySelectorAll('[data-side]'),
    colorButtons: document.querySelectorAll('[data-shirt-color]'),
    canvas3dInner: document.getElementById('canvas3dInner'),
    canvasFrame: document.getElementById('canvasFrame'),
    toggle3dBtn: document.getElementById('btnToggle3dInspect'),
    textInput: document.getElementById('layerTextInput'),
    textColorInput: document.getElementById('layerTextColor'),
    textFontSelect: document.getElementById('layerTextFont'),
    scaleRange: document.getElementById('layerScaleRange'),
    rotateRange: document.getElementById('layerRotateRange'),
    addTextBtn: document.getElementById('btnAddTextLayer'),
    imageUploadInput: document.getElementById('studioImageUpload'),
    centerLayerBtn: document.getElementById('btnCenterLayer'),
    deleteLayerBtn: document.getElementById('btnDeleteLayer'),
    layerList: document.getElementById('studioLayerList'),
    unitPriceLabel: document.getElementById('studioUnitPrice'),
    totalPriceLabel: document.getElementById('studioTotalPrice'),
    discountNote: document.getElementById('studioDiscountNote'),
    downloadPngBtn: document.getElementById('btnDownloadMockup'),
    saveCartBtn: document.getElementById('btnSaveToCart'),
    statusBox: document.getElementById('studioFeedback'),
  };

  function isLightHex(hex) {
    const clean = String(hex || '').replace('#', '');
    if (clean.length !== 6) return false;
    const r = parseInt(clean.slice(0, 2), 16);
    const g = parseInt(clean.slice(2, 4), 16);
    const b = parseInt(clean.slice(4, 6), 16);
    const luminance = (0.299 * r + 0.587 * g + 0.114 * b) / 255;
    return luminance > 0.65;
  }

  function currentLayers() {
    return state.layersBySide[state.printSide];
  }

  function selectedLayer() {
    return currentLayers().find((l) => l.id === state.selectedLayerId) || null;
  }

  function formatRupiah(num) {
    return 'Rp ' + Math.round(num).toLocaleString('id-ID');
  }

  function computePrice() {
    const rules = config.pricing || {};
    const methodKey = 'method_' + state.printMethod.toLowerCase();
    const sizeKey = 'size_' + state.printSize.toLowerCase();

    const methodCost = Number(rules[methodKey] ?? 25000);
    const areaCost = state.printMethod === 'POLOS' ? 0 : Number(rules[sizeKey] ?? 10000);
    const xxlCost = state.shirtSize === 'XXL' ? Number(rules.shirt_xxl ?? 10000) : 0;

    const rawUnit = state.basePrice + methodCost + areaCost + xxlCost;
    const qty = Math.max(1, Number(state.quantity) || 1);

    let discount = 0;
    if (qty >= 50) discount = 0.22;
    else if (qty >= 24) discount = 0.15;
    else if (qty >= 12) discount = 0.08;

    const unitPrice = Math.round(rawUnit * (1 - discount));
    const total = unitPrice * qty;

    if (els.unitPriceLabel) els.unitPriceLabel.textContent = formatRupiah(unitPrice);
    if (els.totalPriceLabel) els.totalPriceLabel.textContent = formatRupiah(total);
    if (els.discountNote) {
      els.discountNote.textContent =
        discount > 0
          ? `Diskon kuantitas ${Math.round(discount * 100)}% aktif (${qty} pcs)`
          : 'Pesan minimal 12 pcs untuk diskon lusinan 8%';
    }

    return { unitPrice, total };
  }

  function drawGarmentBase() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);

    // Subtle registration marks in canvas corners
    ctx.strokeStyle = '#B8B0A2';
    ctx.lineWidth = 1;
    const marks = [
      [20, 20],
      [canvas.width - 20, 20],
      [20, canvas.height - 20],
      [canvas.width - 20, canvas.height - 20],
    ];
    marks.forEach(([mx, my]) => {
      ctx.beginPath();
      ctx.moveTo(mx - 8, my);
      ctx.lineTo(mx + 8, my);
      ctx.moveTo(mx, my - 8);
      ctx.lineTo(mx, my + 8);
      ctx.stroke();
    });

    // T-Shirt Silhouette Path with subtle 3D drop shadow
    ctx.save();
    ctx.shadowColor = 'rgba(24, 23, 21, 0.18)';
    ctx.shadowBlur = 18;
    ctx.shadowOffsetX = 0;
    ctx.shadowOffsetY = 10;

    ctx.beginPath();
    ctx.moveTo(175, 62);
    ctx.quadraticCurveTo(250, 96, 325, 62);
    ctx.lineTo(395, 86);
    ctx.lineTo(465, 178);
    ctx.lineTo(412, 224);
    ctx.lineTo(372, 182);
    ctx.lineTo(372, 505);
    ctx.lineTo(128, 505);
    ctx.lineTo(128, 182);
    ctx.lineTo(88, 224);
    ctx.lineTo(35, 178);
    ctx.lineTo(105, 86);
    ctx.closePath();

    ctx.fillStyle = state.shirtColor;
    ctx.fill();
    ctx.restore();

    // Crisp garment outline
    ctx.save();
    ctx.beginPath();
    ctx.moveTo(175, 62);
    ctx.quadraticCurveTo(250, 96, 325, 62);
    ctx.lineTo(395, 86);
    ctx.lineTo(465, 178);
    ctx.lineTo(412, 224);
    ctx.lineTo(372, 182);
    ctx.lineTo(372, 505);
    ctx.lineTo(128, 505);
    ctx.lineTo(128, 182);
    ctx.lineTo(88, 224);
    ctx.lineTo(35, 178);
    ctx.lineTo(105, 86);
    ctx.closePath();
    ctx.lineWidth = 2.5;
    ctx.strokeStyle = '#181715';
    ctx.stroke();

    // Subtle fabric fold shading along torso edges
    const grad = ctx.createLinearGradient(128, 0, 372, 0);
    grad.addColorStop(0, 'rgba(0,0,0,0.09)');
    grad.addColorStop(0.18, 'rgba(255,255,255,0.04)');
    grad.addColorStop(0.5, 'rgba(255,255,255,0.06)');
    grad.addColorStop(0.82, 'rgba(255,255,255,0.03)');
    grad.addColorStop(1, 'rgba(0,0,0,0.11)');
    ctx.fillStyle = grad;
    ctx.fill();

    // Collar rib detail (deeper curve on front, shallower on back)
    ctx.beginPath();
    if (state.printSide === 'front') {
      ctx.moveTo(175, 62);
      ctx.quadraticCurveTo(250, 114, 325, 62);
    } else {
      ctx.moveTo(175, 62);
      ctx.quadraticCurveTo(250, 82, 325, 62);
    }
    ctx.strokeStyle = isLightHex(state.shirtColor) ? '#A9A192' : '#3B3935';
    ctx.lineWidth = 3;
    ctx.stroke();

    // Bottom double-needle stitch line
    ctx.beginPath();
    ctx.moveTo(132, 492);
    ctx.lineTo(368, 492);
    ctx.setLineDash([4, 4]);
    ctx.lineWidth = 1.2;
    ctx.stroke();
    ctx.restore();
  }

  function drawPrintGuide(showGuides = true) {
    if (!showGuides || state.printMethod === 'POLOS') return;
    const area = printAreas[state.printSize] || printAreas.A4;
    ctx.save();
    ctx.strokeStyle = '#C84323';
    ctx.lineWidth = 1.25;
    ctx.setLineDash([5, 4]);
    ctx.strokeRect(area.x, area.y, area.w, area.h);
    ctx.setLineDash([]);
    ctx.fillStyle = '#C84323';
    ctx.font = '600 11px monospace';
    ctx.fillText(`${state.printSide.toUpperCase()} - ${area.label}`, area.x, area.y - 6);
    ctx.restore();
  }

  function getLayerBounds(layer) {
    if (layer.type === 'image' && layer.img) {
      const w = layer.baseW * layer.scale;
      const h = layer.baseH * layer.scale;
      return { w, h };
    }
    ctx.save();
    ctx.font = `800 ${Math.round(layer.size * layer.scale)}px ${layer.font}`;
    const metrics = ctx.measureText(layer.text || 'Teks');
    ctx.restore();
    const w = Math.max(40, metrics.width + 16);
    const h = Math.max(24, layer.size * layer.scale * 1.25);
    return { w, h };
  }

  function renderCanvas(showGuides = true) {
    drawGarmentBase();
    drawPrintGuide(showGuides);

    const layers = currentLayers();
    layers.forEach((layer) => {
      ctx.save();
      ctx.translate(layer.x, layer.y);
      ctx.rotate((layer.rotation * Math.PI) / 180);

      if (layer.type === 'image' && layer.img) {
        const w = layer.baseW * layer.scale;
        const h = layer.baseH * layer.scale;
        ctx.drawImage(layer.img, -w / 2, -h / 2, w, h);
      } else {
        const fontSize = Math.round(layer.size * layer.scale);
        ctx.font = `800 ${fontSize}px ${layer.font}`;
        ctx.fillStyle = layer.color;
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(layer.text, 0, 0);
      }

      if (showGuides && layer.id === state.selectedLayerId) {
        const { w, h } = getLayerBounds(layer);
        ctx.strokeStyle = '#C84323';
        ctx.lineWidth = 1.5;
        ctx.strokeRect(-w / 2 - 4, -h / 2 - 4, w + 8, h + 8);
      }
      ctx.restore();
    });
  }

  function syncLayerControls(keepTextInput = false) {
    const layers = currentLayers();
    if (els.layerList) {
      els.layerList.innerHTML = '';
      if (layers.length === 0) {
        const li = document.createElement('li');
        li.className = 'mono-meta';
        li.textContent = 'Belum ada elemen di sisi ini.';
        els.layerList.appendChild(li);
      } else {
        layers.forEach((layer, idx) => {
          const li = document.createElement('li');
          li.className = 'layer-item' + (layer.id === state.selectedLayerId ? ' is-selected' : '');
          const label = layer.type === 'text' ? `Teks: ${layer.text.slice(0, 16)}` : `Gambar #${idx + 1}`;
          const labelEl = document.createElement('span');
          labelEl.textContent = label;
          li.appendChild(labelEl);
          const pickBtn = document.createElement('button');
          pickBtn.type = 'button';
          pickBtn.className = 'btn btn-outline btn-sm';
          pickBtn.textContent = 'Pilih';
          pickBtn.addEventListener('click', () => {
            state.selectedLayerId = layer.id;
            syncLayerControls();
            renderCanvas(true);
          });
          li.appendChild(pickBtn);
          els.layerList.appendChild(li);
        });
      }
    }

    const active = selectedLayer();
    if (!active) return;

    if (els.scaleRange) els.scaleRange.value = String(active.scale);
    if (els.rotateRange) els.rotateRange.value = String(active.rotation);
    if (active.type === 'text') {
      if (els.textInput && !keepTextInput) els.textInput.value = active.text;
      if (els.textColorInput) els.textColorInput.value = active.color;
      if (els.textFontSelect) els.textFontSelect.value = active.font;
    }
  }

  // Pointer interaction on canvas with rotation-aware hit testing
  function getCanvasCoords(event) {
    const rect = canvas.getBoundingClientRect();
    const scaleX = canvas.width / rect.width;
    const scaleY = canvas.height / rect.height;
    return {
      x: (event.clientX - rect.left) * scaleX,
      y: (event.clientY - rect.top) * scaleY,
    };
  }

  function isPointInLayer(pt, layer) {
    const { w, h } = getLayerBounds(layer);
    const dx = pt.x - layer.x;
    const dy = pt.y - layer.y;
    const rad = (-layer.rotation * Math.PI) / 180;
    const localX = dx * Math.cos(rad) - dy * Math.sin(rad);
    const localY = dx * Math.sin(rad) + dy * Math.cos(rad);
    return Math.abs(localX) <= w / 2 + 10 && Math.abs(localY) <= h / 2 + 10;
  }

  canvas.addEventListener('pointerdown', (e) => {
    const pt = getCanvasCoords(e);
    const layers = currentLayers();
    for (let i = layers.length - 1; i >= 0; i--) {
      const layer = layers[i];
      if (isPointInLayer(pt, layer)) {
        state.selectedLayerId = layer.id;
        state.dragging = true;
        state.dragOffsetX = pt.x - layer.x;
        state.dragOffsetY = pt.y - layer.y;
        canvas.setPointerCapture(e.pointerId);
        syncLayerControls();
        renderCanvas(true);
        return;
      }
    }
  });

  canvas.addEventListener('pointermove', (e) => {
    if (!state.dragging) return;
    const pt = getCanvasCoords(e);
    const active = selectedLayer();
    if (!active) return;
    active.x = Math.max(135, Math.min(365, pt.x - state.dragOffsetX));
    active.y = Math.max(115, Math.min(475, pt.y - state.dragOffsetY));
    renderCanvas(true);
  });

  const endCanvasDrag = (e) => {
    if (state.dragging) {
      state.dragging = false;
      try {
        canvas.releasePointerCapture(e.pointerId);
      } catch (_) {}
    }
  };
  canvas.addEventListener('pointerup', endCanvasDrag);
  canvas.addEventListener('pointercancel', endCanvasDrag);

  // Optional 3D Garment Inspection Tilt on Canvas Frame
  if (els.toggle3dBtn && els.canvas3dInner && els.canvasFrame) {
    els.toggle3dBtn.addEventListener('click', () => {
      state.inspect3D = !state.inspect3D;
      els.toggle3dBtn.classList.toggle('is-active', state.inspect3D);
      els.toggle3dBtn.textContent = state.inspect3D ? 'Tutup Putar 3D' : 'Putar 3D';
      if (!state.inspect3D) {
        els.canvas3dInner.style.transform = '';
      } else {
        els.canvas3dInner.style.transform = 'rotateX(10deg) rotateY(-12deg)';
      }
    });
  }

  // Form & Tool Bindings
  if (els.productSelect) {
    els.productSelect.addEventListener('change', () => {
      const opt = els.productSelect.options[els.productSelect.selectedIndex];
      state.productId = Number(els.productSelect.value);
      state.basePrice = Number(opt?.dataset.price || 68000);
      const prodObj = productsMap[state.productId];
      if (els.fabricMeta && prodObj) {
        els.fabricMeta.textContent = `${prodObj.fabric_spec} (${prodObj.gsm} GSM)`;
      }
      computePrice();
    });
  }

  if (els.shirtSizeSelect) {
    els.shirtSizeSelect.addEventListener('change', () => {
      state.shirtSize = els.shirtSizeSelect.value;
      computePrice();
    });
  }

  if (els.printMethodSelect) {
    els.printMethodSelect.addEventListener('change', () => {
      state.printMethod = els.printMethodSelect.value;
      computePrice();
      renderCanvas(true);
    });
  }

  if (els.printSizeSelect) {
    els.printSizeSelect.addEventListener('change', () => {
      state.printSize = els.printSizeSelect.value;
      computePrice();
      renderCanvas(true);
    });
  }

  if (els.qtyInput) {
    els.qtyInput.addEventListener('input', () => {
      state.quantity = Math.max(1, Number(els.qtyInput.value) || 1);
      computePrice();
    });
  }

  // 3D Garment Turn when switching Front / Back
  els.sideButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const nextSide = btn.dataset.side || 'front';
      if (nextSide === state.printSide) return;

      els.sideButtons.forEach((b) => b.classList.toggle('is-active', b === btn));

      const applySideSwap = () => {
        state.printSide = nextSide;
        const list = currentLayers();
        state.selectedLayerId = list.length ? list[list.length - 1].id : null;
        syncLayerControls();
        renderCanvas(true);
      };

      const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      if (els.canvas3dInner && !prefersReduced) {
        els.canvas3dInner.classList.add('is-flipping-out');
        window.setTimeout(() => {
          applySideSwap();
          els.canvas3dInner.classList.remove('is-flipping-out');
          els.canvas3dInner.classList.add('is-flipping-in');
          void els.canvas3dInner.offsetWidth;
          els.canvas3dInner.classList.remove('is-flipping-in');
        }, 220);
      } else {
        applySideSwap();
      }
    });
  });

  // Shirt Color Swatch Selection with automatic text contrast adaptation
  els.colorButtons.forEach((btn) => {
    btn.addEventListener('click', () => {
      const nextColor = btn.dataset.shirtColor || '#181715';
      const wasLight = isLightHex(state.shirtColor);
      const nowLight = isLightHex(nextColor);

      state.shirtColor = nextColor;
      els.colorButtons.forEach((b) => b.classList.toggle('is-selected', b === btn));

      // Auto-adapt default contrast text color so text never disappears on white/cream shirts
      const active = selectedLayer();
      if (active && active.type === 'text') {
        if (!wasLight && nowLight && active.color.toUpperCase() === '#FAF8F4') {
          active.color = '#181715';
          if (els.textColorInput) els.textColorInput.value = '#181715';
        } else if (wasLight && !nowLight && active.color.toUpperCase() === '#181715') {
          active.color = '#FAF8F4';
          if (els.textColorInput) els.textColorInput.value = '#FAF8F4';
        }
      }

      renderCanvas(true);
    });
  });

  if (els.textInput) {
    els.textInput.addEventListener('input', () => {
      const active = selectedLayer();
      if (active && active.type === 'text') {
        active.text = els.textInput.value || ' ';
        syncLayerControls(true);
        renderCanvas(true);
      }
    });
  }

  if (els.textColorInput) {
    els.textColorInput.addEventListener('input', () => {
      const active = selectedLayer();
      if (active && active.type === 'text') {
        active.color = els.textColorInput.value;
        renderCanvas(true);
      }
    });
  }

  if (els.textFontSelect) {
    els.textFontSelect.addEventListener('change', () => {
      const active = selectedLayer();
      if (active && active.type === 'text') {
        active.font = els.textFontSelect.value;
        renderCanvas(true);
      }
    });
  }

  if (els.scaleRange) {
    els.scaleRange.addEventListener('input', () => {
      const active = selectedLayer();
      if (active) {
        active.scale = Number(els.scaleRange.value);
        renderCanvas(true);
      }
    });
  }

  if (els.rotateRange) {
    els.rotateRange.addEventListener('input', () => {
      const active = selectedLayer();
      if (active) {
        active.rotation = Number(els.rotateRange.value);
        renderCanvas(true);
      }
    });
  }

  if (els.addTextBtn) {
    els.addTextBtn.addEventListener('click', () => {
      const id = 'layer_' + Date.now();
      const contrastColor = isLightHex(state.shirtColor) ? '#181715' : '#FAF8F4';
      currentLayers().push({
        id,
        type: 'text',
        text: (els.textInput && els.textInput.value.trim()) || 'KARYA LOKAL',
        font: (els.textFontSelect && els.textFontSelect.value) || 'sans-serif',
        size: 28,
        color: contrastColor,
        x: 250,
        y: 250,
        scale: 1,
        rotation: 0,
      });
      state.selectedLayerId = id;
      syncLayerControls();
      renderCanvas(true);
    });
  }

  if (els.imageUploadInput) {
    els.imageUploadInput.addEventListener('change', () => {
      const file = els.imageUploadInput.files && els.imageUploadInput.files[0];
      if (!file) return;
      const reader = new FileReader();
      reader.onload = (ev) => {
        const img = new Image();
        img.onload = () => {
          const maxDim = 140;
          const ratio = Math.min(maxDim / Math.max(1, img.width), maxDim / Math.max(1, img.height), 1);
          const id = 'img_' + Date.now();
          currentLayers().push({
            id,
            type: 'image',
            img,
            baseW: Math.max(16, Math.round(img.width * ratio)),
            baseH: Math.max(16, Math.round(img.height * ratio)),
            x: 250,
            y: 240,
            scale: 1,
            rotation: 0,
          });
          state.selectedLayerId = id;
          syncLayerControls();
          renderCanvas(true);
          els.imageUploadInput.value = '';
        };
        img.onerror = () => {
          if (els.statusBox) {
            els.statusBox.className = 'alert alert-error';
            els.statusBox.textContent = 'Gambar tidak dapat dimuat ke kanvas. Gunakan PNG, JPG, WEBP, atau SVG valid.';
          }
          els.imageUploadInput.value = '';
        };
        img.src = String(ev.target.result);
      };
      reader.readAsDataURL(file);
    });
  }

  if (els.centerLayerBtn) {
    els.centerLayerBtn.addEventListener('click', () => {
      const active = selectedLayer();
      if (active) {
        active.x = 250;
        renderCanvas(true);
      }
    });
  }

  if (els.deleteLayerBtn) {
    els.deleteLayerBtn.addEventListener('click', () => {
      const list = currentLayers();
      const idx = list.findIndex((l) => l.id === state.selectedLayerId);
      if (idx !== -1) {
        list.splice(idx, 1);
        state.selectedLayerId = list.length ? list[list.length - 1].id : null;
        syncLayerControls();
        renderCanvas(true);
      }
    });
  }

  if (els.downloadPngBtn) {
    els.downloadPngBtn.addEventListener('click', () => {
      renderCanvas(false);
      const link = document.createElement('a');
      link.download = 'underdawg-mockup-' + Date.now() + '.png';
      link.href = canvas.toDataURL('image/png');
      link.click();
      renderCanvas(true);
    });
  }

  if (els.saveCartBtn) {
    els.saveCartBtn.addEventListener('click', async () => {
      const csrfMeta = document.querySelector('meta[name="csrf-token"]');
      const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

      els.saveCartBtn.disabled = true;
      els.saveCartBtn.textContent = 'Menyimpan Desain...';
      if (els.statusBox) {
        els.statusBox.textContent = '';
      }

      // Render clean preview without selection box
      renderCanvas(false);
      const previewDataUrl = canvas.toDataURL('image/png');
      renderCanvas(true);

      const serializableLayers = {
        front: state.layersBySide.front.map(({ img, ...rest }) => rest),
        back: state.layersBySide.back.map(({ img, ...rest }) => rest),
      };

      try {
        const res = await fetch(config.saveEndpoint, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': csrfToken || '',
          },
          body: JSON.stringify({
            csrf_token: csrfToken,
            product_id: state.productId,
            shirt_color: state.shirtColor,
            shirt_size: state.shirtSize,
            print_side: state.printSide,
            print_method: state.printMethod,
            print_size: state.printSize,
            quantity: state.quantity,
            canvas_json: serializableLayers,
            preview_image: previewDataUrl,
          }),
        });

        const data = await res.json();
        if (!res.ok || !data.ok) {
          throw new Error(data.error || 'Gagal menyimpan desain ke keranjang.');
        }

        const headerBadge = document.getElementById('headerCartCount');
        if (headerBadge && typeof data.cart_count !== 'undefined') {
          headerBadge.textContent = String(data.cart_count);
          headerBadge.classList.remove('is-badge-pulse');
          void headerBadge.offsetWidth;
          headerBadge.classList.add('is-badge-pulse');
        }

        if (els.statusBox) {
          els.statusBox.className = 'alert alert-success';
          els.statusBox.textContent = '';
          const msg = document.createElement('span');
          msg.append('Desain ');
          const code = document.createElement('strong');
          code.textContent = String(data.design_code || '');
          const link = document.createElement('a');
          link.href = config.cartUrl;
          link.textContent = 'Lihat Keranjang';
          msg.append(code, ' masuk keranjang. ', link);
          els.statusBox.appendChild(msg);
        }
      } catch (err) {
        if (els.statusBox) {
          els.statusBox.className = 'alert alert-error';
          els.statusBox.textContent = err.message || 'Terjadi kesalahan saat menyimpan.';
        }
      } finally {
        els.saveCartBtn.disabled = false;
        els.saveCartBtn.textContent = 'Simpan & Masukkan Keranjang';
      }
    });
  }

  // Initial render
  computePrice();
  syncLayerControls();
  renderCanvas(true);
});
