/*
 | Admin console behaviour.
 |
 | Deliberately small: the console is a server-rendered tool. Only add script
 | here when no HTML or CSS solution exists. Submenus use <details>; this file
 | only handles what <details> cannot: the mobile drawer and closing a menu when
 | you click away from it.
 */

const pad = (value) => String(value).padStart(2, '0');

/* Live console clock. */
const clocks = document.querySelectorAll('[data-local-clock]');

if (clocks.length > 0) {
    const tick = () => {
        const now = new Date();
        const time = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;

        clocks.forEach((clock) => {
            clock.textContent = time;
        });
    };

    tick();
    window.setInterval(tick, 1000);
}

/*
 * A long form holds work the user cannot see. The note in the save bar is that work's
 * only signal; submitting clears it.
 */
const dirtyNote = document.querySelector('[data-dirty-note]');
const dirtyForm = dirtyNote?.closest('form') ?? null;

const markFormDirty = () => {
    if (dirtyNote) {
        dirtyNote.hidden = false;
    }
};

if (dirtyNote && dirtyForm) {
    ['input', 'change', 'trix-change'].forEach((type) => dirtyForm.addEventListener(type, markFormDirty));
    dirtyForm.addEventListener('submit', () => {
        dirtyNote.hidden = true;
    });
}

/* Sidebar drawer (small screens only; CSS keeps it fixed open on desktop). */
const sidebar = document.querySelector('[data-sidebar]');
const sidebarOverlay = document.querySelector('[data-sidebar-overlay]');
const sidebarToggles = document.querySelectorAll('[data-sidebar-toggle]');

const setSidebar = (open) => {
    if (!sidebar) {
        return;
    }

    sidebar.toggleAttribute('data-closed', !open);
    sidebarOverlay?.classList.toggle('hidden', !open);

    sidebarToggles.forEach((toggle) => toggle.setAttribute('aria-expanded', String(open)));
};

sidebarToggles.forEach((toggle) => {
    toggle.addEventListener('click', () => {
        setSidebar(sidebar?.hasAttribute('data-closed') ?? false);
    });
});

sidebarOverlay?.addEventListener('click', () => setSidebar(false));

/* Profile menu: close on outside click and on Escape. */
document.addEventListener('click', (event) => {
    const path = event.composedPath();

    document.querySelectorAll('[data-dropdown][open]').forEach((menu) => {
        if (!path.includes(menu)) {
            menu.open = false;
        }
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') {
        return;
    }

    document.querySelectorAll('[data-dropdown][open]').forEach((menu) => {
        menu.open = false;
    });

    setSidebar(false);
});

/* Permission picker: one toggle per group. Checks everything when any box is clear. */
document.querySelectorAll('[data-check-all]').forEach((button) => {
    button.addEventListener('click', () => {
        const scope = button.closest('[data-check-scope]');

        if (! scope) {
            return;
        }

        const boxes = Array.from(scope.querySelectorAll('input[type="checkbox"]'));
        const turnOn = boxes.some((box) => ! box.checked);

        boxes.forEach((box) => {
            box.checked = turnOn;
        });
    });
});

/* Mirror of Str::slug(), good enough to seed a field before the server confirms it. */
const slugify = (value) => value
    .normalize('NFKD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-+|-+$/g, '');

/*
 * Slug fields. The slug follows the name until the user edits the slug box itself;
 * clearing that box hands it back to the name. A slug the server already filled in
 * counts as the user's, so editing a record keeps its URL.
 */
document.querySelectorAll('[data-slug-source]').forEach((source) => {
    const target = document.getElementById(source.dataset.slugSource);

    if (! target) {
        return;
    }

    let manual = target.value.trim() !== '';

    target.addEventListener('input', () => {
        manual = target.value.trim() !== '';
    });

    source.addEventListener('input', () => {
        if (manual) {
            return;
        }

        target.value = slugify(source.value);
    });

    if (! manual && target.value.trim() === '' && source.value.trim() !== '') {
        target.value = slugify(source.value);
    }
});

/*
 * Product variants: rows are cloned from a template so the form can grow without a
 * round trip. A removed row is simply absent from the payload, which the server reads
 * as "delete that variant".
 */
const variantRows = document.querySelector('[data-variant-rows]');
const variantTemplate = document.querySelector('[data-variant-template]');
const variantAdd = document.querySelector('[data-variant-add]');

if (variantRows && variantTemplate && variantAdd) {
    /* The number is the row's place in the list, so it is rewritten after every change. */
    const numberVariants = () => {
        const word = variantRows.dataset.variantWord ?? '';

        variantRows.querySelectorAll('[data-variant-number]').forEach((label, position) => {
            label.textContent = `${word} ${String(position + 1).padStart(2, '0')}`.trim();
        });
    };

    variantAdd.addEventListener('click', () => {
        const index = Number(variantRows.dataset.nextIndex || 0);

        variantRows.dataset.nextIndex = String(index + 1);
        variantRows.insertAdjacentHTML(
            'beforeend',
            variantTemplate.innerHTML.replaceAll('__INDEX__', String(index)),
        );

        numberVariants();
    });

    variantRows.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-variant-remove]');

        if (remove) {
            remove.closest('[data-variant-row]')?.remove();
            numberVariants();
        }
    });

    numberVariants();
}

/*
 * Product pricing: show what the discount works out to while typing. The server
 * recalculates and stores the real price on save; this is only the preview.
 */
const priceInput = document.getElementById('original_price');
const discountType = document.getElementById('discount_type');
const discountValue = document.getElementById('discount_value');
const priceOutput = document.querySelector('[data-price-output]');
const priceBadge = document.querySelector('[data-price-badge]');

if (priceInput && discountType && discountValue && priceOutput && priceBadge) {
    const toMinor = (value) => Math.round((parseFloat(value) || 0) * 100);

    const renderPrice = () => {
        const original = toMinor(priceInput.value);
        const entered = toMinor(discountValue.value);
        const percent = Math.min(Math.max(entered / 100, 0), 100);

        let price = original;

        if (discountType.value === 'percent') {
            price = original - Math.round(original * percent / 100);
        } else if (discountType.value === 'amount') {
            price = original - entered;
        }

        priceOutput.textContent = (Math.max(price, 0) / 100).toFixed(2);

        /* The badge says why the price is this number; with no discount there is none. */
        if (discountType.value === 'percent' && percent > 0) {
            priceBadge.textContent = `−${Number(percent.toFixed(2))}%`;
            priceBadge.hidden = false;
        } else if (discountType.value === 'amount' && entered > 0) {
            priceBadge.textContent = `−${(entered / 100).toFixed(2)}`;
            priceBadge.hidden = false;
        } else {
            priceBadge.hidden = true;
        }
    };

    [priceInput, discountValue].forEach((input) => input.addEventListener('input', renderPrice));
    discountType.addEventListener('change', renderPrice);

    renderPrice();
}

/*
 * Destructive submits that live inside another form: the browser's own dialog. A
 * popover would be clipped by the scrolling column, and a nested <form> is dropped by
 * the HTML parser, which also swallows the outer form's Save button.
 */
document.addEventListener('submit', (event) => {
    const message = event.submitter?.dataset.confirm;

    if (message && ! window.confirm(message)) {
        event.preventDefault();
    }
});

/*
 * Photos.
 *
 * One gallery holds both what is stored and what is only picked so far. Adding is
 * additive: every pick and every drop joins the same pending set, capped at what the
 * server accepts. Nothing here saves on its own — a stored photo's delete is a button
 * that hides its tile and enables the removal input, and its replacement is a file the
 * same save picks up.
 */
const photoGrid = document.querySelector('[data-photo-drop]');
const photoInput = document.querySelector('[data-image-input]');
const photoTemplate = document.querySelector('[data-photo-template]');

if (photoGrid && photoInput && photoTemplate) {
    const max = Number(photoInput.dataset.imageMax || 8);
    const addTile = photoInput.closest('li');

    let pending = Array.from(photoInput.files);
    let objectUrls = [];

    const syncInput = () => {
        const transfer = new DataTransfer();

        pending.forEach((file) => transfer.items.add(file));

        photoInput.files = transfer.files;
    };

    const renderPending = () => {
        objectUrls.forEach((url) => URL.revokeObjectURL(url));
        objectUrls = [];

        photoGrid.querySelectorAll('[data-photo-new]').forEach((tile) => tile.remove());

        pending.forEach((file, index) => {
            const tile = photoTemplate.content.firstElementChild.cloneNode(true);
            const url = URL.createObjectURL(file);

            objectUrls.push(url);
            tile.querySelector('[data-photo-image]').src = url;
            tile.querySelector('[data-photo-remove]').dataset.photoRemove = String(index);

            photoGrid.insertBefore(tile, addTile);
        });
    };

    const addPhotoFiles = (files) => {
        if (files.length === 0) {
            return;
        }

        pending = [...pending, ...files].slice(0, max);

        syncInput();
        renderPending();
        markFormDirty();
    };

    photoInput.addEventListener('change', () => addPhotoFiles(Array.from(photoInput.files)));

    /* Dropping anywhere over the gallery adds to the same pending set a pick would. */
    let dragDepth = 0;

    const highlightDrop = (on) => {
        ['ring-2', 'ring-inset', 'ring-accent'].forEach((name) => photoGrid.classList.toggle(name, on));
    };

    photoGrid.addEventListener('dragenter', (event) => {
        event.preventDefault();
        dragDepth += 1;
        highlightDrop(true);
    });

    photoGrid.addEventListener('dragover', (event) => event.preventDefault());

    photoGrid.addEventListener('dragleave', () => {
        dragDepth = Math.max(0, dragDepth - 1);

        if (dragDepth === 0) {
            highlightDrop(false);
        }
    });

    photoGrid.addEventListener('drop', (event) => {
        event.preventDefault();

        dragDepth = 0;
        highlightDrop(false);

        addPhotoFiles(Array.from(event.dataTransfer?.files ?? []).filter((file) => file.type.startsWith('image/')));
    });

    photoGrid.addEventListener('click', (event) => {
        const picked = event.target.closest('[data-photo-remove]');

        if (picked) {
            pending = pending.filter((_, index) => index !== Number(picked.dataset.photoRemove));

            syncInput();
            renderPending();
            markFormDirty();

            return;
        }

        const replace = event.target.closest('[data-photo-replace]');

        if (replace) {
            replace.closest('[data-photo-tile]')?.querySelector('[data-photo-replacement]')?.click();

            return;
        }

        /* The tile goes away now; its row goes away on save. */
        const stored = event.target.closest('[data-photo-delete]');

        if (! stored) {
            return;
        }

        const tile = stored.closest('[data-photo-tile]');
        const removal = tile?.querySelector('[data-photo-removal]');

        if (removal) {
            removal.disabled = false;
        }

        if (tile) {
            tile.hidden = true;
        }

        markFormDirty();
    });

    /*
     * A replacement swaps the tile's picture straight away, so the pick is visible
     * before the save. Without it the tile keeps showing the photo being replaced and
     * the pick reads as a control that did nothing.
     */
    photoGrid.addEventListener('change', (event) => {
        const input = event.target.closest('[data-photo-replacement]');
        const file = input?.files?.[0];

        if (! input || ! file) {
            return;
        }

        const image = input.closest('[data-photo-tile]')?.querySelector('[data-photo-image]');

        if (! image) {
            return;
        }

        if (image.dataset.objectUrl) {
            URL.revokeObjectURL(image.dataset.objectUrl);
        }

        const url = URL.createObjectURL(file);

        image.dataset.objectUrl = url;
        image.src = url;
        image.classList.add('border-accent');

        markFormDirty();
    });

    renderPending();
}

/*
 * Description editor. Trix is imported only where an editor exists, so its chunk is
 * never downloaded on the pages that have no description to write. Trix keeps the
 * hidden input in step with the surface by itself, so there is no sync code here.
 */
const editorInput = document.querySelector('[data-editor-input]');
const editorToolbar = document.querySelector('[data-editor-toolbar]');

/*
 * Trix applies a toolbar attribute on mousedown, and its own buttons carry tabindex="-1"
 * so the press never takes the caret off the surface. Our buttons stay reachable by Tab,
 * so the same thing is done explicitly here, and Enter or Space is turned into the
 * mousedown Trix is listening for.
 */
if (editorToolbar) {
    editorToolbar.addEventListener('mousedown', (event) => {
        if (event.target.closest('button')) {
            event.preventDefault();
        }
    });

    editorToolbar.addEventListener('keydown', (event) => {
        const button = event.target.closest('button');

        if (! button || (event.key !== 'Enter' && event.key !== ' ')) {
            return;
        }

        event.preventDefault();
        button.dispatchEvent(new MouseEvent('mousedown', { bubbles: true, cancelable: true }));
    });
}

if (editorInput) {
    import('trix/dist/trix.esm.min.js').catch(() => {
        // Trix could not load: swap in a plain field so the form still works.
        const fallback = document.createElement('textarea');

        fallback.name = editorInput.name;
        fallback.rows = 8;
        fallback.value = editorInput.value;
        fallback.className = 'block w-full rounded-admin border border-line-strong bg-surface px-3 py-2.5 text-[15px] text-ink focus:border-accent focus:ring-[3px] focus:ring-accent/20 focus:outline-none';

        editorInput.removeAttribute('name');

        document.querySelector('[data-editor]')?.replaceChildren(fallback);
    });
}

/*
 * Keywords as tags. The plain input stays the form's value; with script on it is hidden
 * and a chip editor takes its place, writing the comma separated list back on every
 * change.
 */
const keywordsSource = document.querySelector('[data-keywords-source]');
const keywordsEditor = document.querySelector('[data-keywords-editor]');
const keywordsChips = document.querySelector('[data-keyword-chips]');
const keywordInput = document.querySelector('[data-keyword-input]');

if (keywordsSource && keywordsEditor && keywordsChips && keywordInput) {
    const readKeywords = () => keywordsSource.value
        .split(',')
        .map((word) => word.trim())
        .filter((word) => word !== '');

    const writeKeywords = (words) => {
        keywordsSource.value = [...new Set(words)].join(', ');
    };

    const removeIcon = () => {
        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        const path = document.createElementNS('http://www.w3.org/2000/svg', 'path');

        svg.setAttribute('viewBox', '0 0 20 20');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('class', 'size-3');
        path.setAttribute('d', 'M6 6l8 8M14 6l-8 8');
        path.setAttribute('stroke', 'currentColor');
        path.setAttribute('stroke-width', '1.5');
        path.setAttribute('stroke-linecap', 'round');
        svg.append(path);

        return svg;
    };

    const renderChips = () => {
        keywordsChips.replaceChildren();

        readKeywords().forEach((word) => {
            const chip = document.createElement('span');
            chip.className = 'inline-flex items-center gap-1 rounded-admin border border-line bg-canvas py-1 pr-1 pl-2 text-[13px] text-ink-soft';

            const label = document.createElement('span');
            label.textContent = word;

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'flex size-5 items-center justify-center rounded-admin text-ink-muted transition-colors hover:bg-danger-soft hover:text-danger focus-visible:ring-2 focus-visible:ring-accent focus-visible:ring-offset-2 focus-visible:ring-offset-canvas focus-visible:outline-none';
            remove.setAttribute('aria-label', (keywordsSource.dataset.removeLabel ?? 'Remove') + ' ' + word);
            remove.append(removeIcon());

            remove.addEventListener('click', () => {
                writeKeywords(readKeywords().filter((item) => item !== word));
                renderChips();
            });

            chip.append(label, remove);
            keywordsChips.append(chip);
        });
    };

    const addKeyword = () => {
        const typed = keywordInput.value.trim();

        if (typed === '') {
            return;
        }

        writeKeywords([...readKeywords(), ...typed.split(',')]);
        keywordInput.value = '';
        renderChips();
    };

    keywordInput.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ',') {
            event.preventDefault();
            addKeyword();

            return;
        }

        if (event.key === 'Backspace' && keywordInput.value === '') {
            const words = readKeywords();
            words.pop();
            writeKeywords(words);
            renderChips();
        }
    });

    keywordInput.addEventListener('blur', addKeyword);
    keywordsSource.form?.addEventListener('submit', addKeyword);

    keywordsSource.hidden = true;
    keywordsEditor.hidden = false;
    renderChips();
}

/*
 * New order.
 *
 * The product list adds lines without a round trip, the phone number brings the
 * customer's history with it, and the money is previewed while the lines change.
 * Every number here is a preview: the server reads each line from the catalog and
 * works the money out again on save.
 */
const orderLines = document.querySelector('[data-order-lines]');
const lineTemplate = document.querySelector('[data-line-template]');
const productPicker = document.querySelector('[data-product-picker]');
const productDialog = document.querySelector('[data-product-dialog]');

if (orderLines && lineTemplate) {
    const linesEmpty = document.querySelector('[data-lines-empty]');
    const deliveryInput = document.querySelector('[data-order-delivery]');
    const discountTypeInput = document.querySelector('[data-order-discount-type]');
    const discountValueInput = document.querySelector('[data-order-discount-value]');
    const discountSuffix = document.querySelector('[data-discount-suffix]');
    const discountNote = document.querySelector('[data-discount-note]');
    const paidInput = document.querySelector('#paid');
    const totals = {
        subtotal: document.querySelector('[data-total-subtotal]'),
        delivery: document.querySelector('[data-total-delivery]'),
        discount: document.querySelector('[data-total-discount]'),
        total: document.querySelector('[data-total-total]'),
        due: document.querySelector('[data-total-due]'),
    };

    const toMinor = (value) => Math.round((parseFloat(value) || 0) * 100);
    const money = (minor) => (minor / 100).toFixed(2);

    /* A total the page does not carry is simply not written. */
    const setText = (element, value) => {
        if (element) {
            element.textContent = value;
        }
    };

    /* The catalog dialog closes on a pick, so the order — and the notice that a product
       landed on it — is what the user comes back to. */
    const closeProductDialog = () => {
        if (productDialog?.open) {
            productDialog.close();
        }
    };

    const lineRows = () => Array.from(orderLines.querySelectorAll('[data-order-line]'));
    const quantityOf = (row) => Math.max(Number(row.querySelector('[data-line-quantity]').value) || 0, 0);
    const unitPriceOf = (row) => toMinor(row.querySelector('[data-line-unit-price]').dataset.unitPrice);

    /* A line appears without focus moving to it, so the order says what just happened: one
       toast, where the eye already is, and the same element is what a screen reader hears. */
    const orderToast = document.querySelector('[data-order-toast]');
    let toastHideTimer = null;
    let toastFadeTimer = null;

    const announceLine = (name, quantity, increased) => {
        if (! orderToast) {
            return;
        }

        const label = increased
            ? (orderLines.dataset.increasedLabel ?? ':name')
            : (orderLines.dataset.addedLabel ?? ':name');

        orderToast.querySelector('[data-order-toast-word]').textContent = increased
            ? (orderLines.dataset.increasedWord ?? '')
            : (orderLines.dataset.addedWord ?? '');

        orderToast.querySelector('[data-order-toast-text]').textContent = label
            .replace(':name', name ?? '')
            .replace(':quantity', String(quantity));

        /* A second add replaces the first notice instead of stacking beside it. */
        window.clearTimeout(toastHideTimer);
        window.clearTimeout(toastFadeTimer);

        orderToast.hidden = false;

        /* Shown in the same task it is unhidden: an animation frame is not something a
           backgrounded tab can be relied on to give. The fade out still fades. */
        orderToast.classList.remove('opacity-0');

        toastHideTimer = window.setTimeout(() => {
            orderToast.classList.add('opacity-0');
            toastFadeTimer = window.setTimeout(() => {
                orderToast.hidden = true;
            }, 150);
        }, 2600);
    };

    const renderTotals = () => {
        let subtotal = 0;

        lineRows().forEach((row) => {
            const lineTotal = unitPriceOf(row) * quantityOf(row);

            subtotal += lineTotal;
            row.querySelector('[data-line-total]').textContent = money(lineTotal);
        });

        const delivery = toMinor(deliveryInput?.value);
        const entered = toMinor(discountValueInput?.value);
        const discount = discountTypeInput?.value === 'percent'
            ? Math.round(subtotal * Math.min(Math.max(entered / 100, 0), 100) / 100)
            : (discountTypeInput?.value === 'amount' ? entered : 0);
        const total = Math.max(subtotal + delivery - discount, 0);
        const due = Math.max(total - toMinor(paidInput?.value), 0);

        setText(totals.subtotal, money(subtotal));
        setText(totals.delivery, money(delivery));
        setText(totals.discount, money(discount));
        setText(totals.total, money(total));
        setText(totals.due, money(due));

        /* The unit follows the type, and the money the discount works out to is written
           beside it: a percentage on its own does not say what it costs. */
        if (discountSuffix) {
            discountSuffix.hidden = discountTypeInput?.value !== 'percent';
        }

        if (discountNote) {
            discountNote.hidden = discount <= 0;
            discountNote.textContent = discount > 0 ? `(-${money(discount)})` : '';
        }

        /* Still owed is not a neutral number: it is red while anything is outstanding. */
        if (totals.due) {
            totals.due.classList.toggle('text-danger', due > 0);
            totals.due.classList.toggle('text-ink', due === 0);
        }

        if (linesEmpty) {
            linesEmpty.hidden = lineRows().length > 0;
        }
    };

    const addLine = ({ productId, variantId, name, variantName, sku, price }) => {
        const variant = variantId ?? '';

        /* The same product and variant again is a quantity, not a second line. */
        const existing = lineRows().find((row) => (
            row.querySelector('input[name$="[product_id]"]').value === String(productId)
            && row.querySelector('input[name$="[variant_id]"]').value === String(variant)
        ));

        if (existing) {
            const quantity = existing.querySelector('[data-line-quantity]');

            quantity.value = String(Math.min(quantityOf(existing) + 1, 99));

            renderTotals();
            announceLine(name, quantityOf(existing), true);
            markFormDirty();
            closeProductDialog();

            return;
        }

        const index = Number(orderLines.dataset.nextIndex || 0);

        orderLines.dataset.nextIndex = String(index + 1);
        orderLines.insertAdjacentHTML(
            'beforeend',
            lineTemplate.innerHTML.replaceAll('__INDEX__', String(index)),
        );

        const row = lineRows()[lineRows().length - 1];

        row.querySelector('input[name$="[product_id]"]').value = productId;
        row.querySelector('input[name$="[variant_id]"]').value = variant;
        row.querySelector('[data-line-name]').textContent = name ?? '';
        row.querySelector('[data-line-unit-price]').dataset.unitPrice = price ?? '0.00';
        row.querySelector('[data-line-unit-price]').textContent = price ?? '0.00';

        const variantLabel = row.querySelector('[data-line-variant]');
        const skuLabel = row.querySelector('[data-line-sku]');

        if (variantName) {
            variantLabel.textContent = variantName;
            variantLabel.hidden = false;
        }

        if (sku) {
            skuLabel.textContent = sku;
            skuLabel.hidden = false;
        }

        renderTotals();
        announceLine(name, quantityOf(row), false);
        markFormDirty();
        closeProductDialog();
    };

    orderLines.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-line-remove]');

        if (! remove) {
            return;
        }

        remove.closest('[data-order-line]')?.remove();

        renderTotals();
        markFormDirty();
    });

    orderLines.addEventListener('input', (event) => {
        if (event.target.closest('[data-line-quantity]')) {
            renderTotals();
        }
    });

    /*
     * The picker redraws itself when the filter changes, so its controls are read from the
     * event rather than wired once. A product sold in one version is added straight away; a
     * product sold in several opens the dialog, which is the only place their options fit.
     */
    const variantDialog = document.querySelector('[data-variant-dialog]');
    let variantButton = null;

    if (productPicker) {
        productPicker.addEventListener('click', (event) => {
            const button = event.target.closest('[data-add-product]');

            if (! button) {
                return;
            }

            const card = button.closest('[data-product-card]');
            const options = card?.querySelector('[data-variant-options]');

            if (options && variantDialog) {
                openVariantDialog(options);

                return;
            }

            addLine(lineFor(button, null));
        });
    }

    /**
     * What the order stores for the product a card holds, with the picked variant when
     * there is one. The price shown is a preview: the server reads it again on save.
     */
    const lineFor = (button, option) => ({
        productId: button.dataset.productId,
        variantId: option?.dataset.variantId || null,
        name: button.dataset.productName,
        variantName: option?.dataset.variantName || null,
        sku: option?.dataset.variantSku || button.dataset.productSku || null,
        price: option?.dataset.variantPrice || button.dataset.productPrice,
    });

    const openVariantDialog = (options) => {
        const title = variantDialog.querySelector('[data-variant-title]');
        const list = variantDialog.querySelector('[data-variant-list]');
        const button = options.closest('[data-product-card]')?.querySelector('[data-add-product]');

        if (! title || ! list || ! button) {
            return;
        }

        title.textContent = button.dataset.productName ?? '';
        list.replaceChildren(...Array.from(options.content.children).map((node) => node.cloneNode(true)));

        /* The card that opened the dialog is the card an option belongs to. */
        variantButton = button;
        variantDialog.showModal();

        /* The choice is what the dialog is for, so the caret starts on the first one that
           can actually be picked. */
        list.querySelector('[data-variant-option]:not([disabled])')?.focus();
    };

    if (variantDialog) {
        const list = variantDialog.querySelector('[data-variant-list]');

        list?.addEventListener('click', (event) => {
            const option = event.target.closest('[data-variant-option]');

            if (! option || ! variantButton) {
                return;
            }

            addLine(lineFor(variantButton, option));
            variantDialog.close();
        });

        variantDialog.querySelector('[data-variant-cancel]')?.addEventListener('click', () => variantDialog.close());

        variantDialog.addEventListener('close', () => {
            variantButton = null;
            list?.replaceChildren();
        });
    }

    [deliveryInput, discountValueInput, paidInput].forEach((input) => input?.addEventListener('input', renderTotals));
    discountTypeInput?.addEventListener('change', renderTotals);

    renderTotals();
}

/*
 * Filtering the picker, and walking it.
 *
 * The query goes to the picker's own endpoint instead of a page load, and the answer is
 * the cards to swap in plus the page after them. Reaching the end of the box asks for
 * that page, so a long catalog is walked rather than paged.
 */
if (productPicker) {
    const cards = productPicker.querySelector('[data-product-cards]');
    const sentinel = productPicker.querySelector('[data-products-sentinel]');
    const empty = productPicker.querySelector('[data-products-empty]');
    const status = productPicker.querySelector('[data-products-status]');
    const skeleton = document.querySelector('[data-skeleton-template]');
    const filterForm = document.getElementById('product-filter');

    let nextPage = Number(productPicker.dataset.nextPage) || null;
    let busy = false;
    let asked = 0;

    /* What the URL already asks for needs no second fetch on arrival. */
    let lastQuery = window.location.search.replace(/^\?/, '');

    /* The box is busy while an answer is on its way: the skeletons say so, and so does the
       box itself for a screen reader. */
    const clearSkeletons = () => {
        productPicker.querySelectorAll('[data-skeleton]').forEach((card) => card.remove());
    };

    const setBusy = (on) => {
        productPicker.setAttribute('aria-busy', on ? 'true' : 'false');

        clearSkeletons();

        if (on && skeleton) {
            cards?.insertAdjacentHTML('beforeend', skeleton.innerHTML.repeat(3));
        }
    };

    /* A count is the answer to a question the user just asked, so it is said in full. */
    const announce = (total, message) => {
        if (! status) {
            return;
        }

        const label = total === 1
            ? (productPicker.dataset.countOneLabel ?? '1 product')
            : (productPicker.dataset.countLabel ?? ':count products').replace(':count', String(total));

        status.textContent = total === 0 ? message : label;
    };

    const show = (data, append, message) => {
        clearSkeletons();

        if (append) {
            cards?.insertAdjacentHTML('beforeend', data.html);
        } else if (cards) {
            cards.innerHTML = data.html;
        }

        nextPage = data.next_page;

        if (sentinel) {
            /* Nothing left to ask for means nothing left for the observer to see. */
            sentinel.hidden = nextPage === null;
        }

        if (empty && ! append) {
            empty.hidden = data.total > 0;
        }

        announce(data.total, message);
    };

    const load = async (page, append) => {
        if (busy || ! cards || ! filterForm || (append && nextPage === null)) {
            return;
        }

        busy = true;

        const mine = ++asked;
        const params = new URLSearchParams(new FormData(filterForm));

        params.set('page', String(page));
        setBusy(true);

        try {
            const response = await fetch(`${productPicker.dataset.productsUrl}?${params}`, {
                headers: { Accept: 'application/json' },
            });

            /* A slower answer to an older question must not land on a newer one. */
            if (response.ok && mine === asked) {
                show(await response.json(), append, productPicker.dataset.emptyLabel ?? '');
            }
        } catch {
            /* The list keeps what it already shows. */
        } finally {
            clearSkeletons();
            setBusy(false);

            if (mine === asked) {
                busy = false;
            }
        }
    };

    const filter = () => {
        const params = new URLSearchParams(new FormData(filterForm));
        const query = params.toString();

        if (query === lastQuery) {
            return;
        }

        lastQuery = query;

        /* The query stays in the URL, so a reload comes back to the same list. */
        window.history.replaceState(null, '', `${window.location.pathname}?${query}`);

        productPicker.scrollTop = 0;

        nextPage = 1;
        load(1, false);
    };

    filterForm?.addEventListener('submit', (event) => {
        event.preventDefault();
        filter();
    });

    filterForm?.addEventListener('change', filter);

    /* Typing is not a question per keystroke. */
    const searchInput = filterForm?.querySelector('input[name="search"]');
    let typing = null;

    searchInput?.addEventListener('input', () => {
        window.clearTimeout(typing);
        typing = window.setTimeout(filter, 300);
    });

    /* An empty result carries the action that fills it. */
    productPicker.querySelector('[data-products-clear]')?.addEventListener('click', () => {
        filterForm?.reset();
        filter();
        searchInput?.focus();
    });

    if (sentinel) {
        /* Nothing left to ask for leaves nothing for the observer to see. */
        sentinel.hidden = nextPage === null;

        new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting && nextPage !== null) {
                    load(nextPage, true);
                }
            });
        }, { root: productPicker, rootMargin: '160px' }).observe(sentinel);
    }
}

/*
 * The catalog, summoned when the order needs another product.
 *
 * The order is the page and the catalog is a dialog over it. Opening the dialog puts the
 * caret on the search, because finding a product is what the dialog is for; a pick closes
 * it again, so the order — and the notice that a product landed on it — is what comes back.
 */
if (productDialog) {
    const openButton = document.querySelector('[data-product-dialog-open]');

    openButton?.addEventListener('click', () => {
        productDialog.showModal();
        productDialog.querySelector('input[name="search"]')?.focus();
    });

    productDialog.querySelector('[data-product-dialog-close]')?.addEventListener('click', () => productDialog.close());
}

/*
 * The date range picker on a list page.
 *
 * Two months at a time. The first click picks the start of the range; the second click
 * finishes it — the same day again means one day, another day opens a range. It writes
 * the form's own `from` and `to` fields and submits the form, so the list stays
 * server-rendered. A browser without script gets the two date fields the page carries
 * inside <noscript>.
 */
const rangePicker = document.querySelector('[data-range-picker]');

if (rangePicker) {
    const rangeForm = rangePicker.closest('form');
    const summary = rangePicker.querySelector('[data-range-summary]');
    const monthsHost = rangePicker.querySelector('[data-range-months]');
    const fromField = rangePicker.querySelector('[data-range-from]');
    const toField = rangePicker.querySelector('[data-range-to]');
    const weekdays = JSON.parse(rangePicker.dataset.rangeWeekdays ?? '[]');
    const monthNames = JSON.parse(rangePicker.dataset.rangeMonthNames ?? '[]');
    const anyLabel = rangePicker.dataset.rangeAny ?? '';

    const pad = (value) => String(value).padStart(2, '0');
    const iso = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
    const pretty = (date) => `${pad(date.getDate())} ${(monthNames[date.getMonth()] ?? '').slice(0, 3)} ${date.getFullYear()}`;
    const parse = (value) => {
        const [year, month, day] = (value ?? '').split('-').map(Number);

        return year && month && day ? new Date(year, month - 1, day) : null;
    };
    const sameDay = (a, b) => a !== null && b !== null && iso(a) === iso(b);

    let start = parse(fromField.value);
    let end = parse(toField.value);
    let anchor = start ?? new Date();
    let opened = null;
    let changed = false;

    const classes = (date, month, dayStart, dayEnd) => {
        const outside = date.getMonth() !== month;
        const selected = sameDay(date, dayStart) || sameDay(date, dayEnd);
        const within = dayStart !== null && dayEnd !== null && date > dayStart && date < dayEnd;

        if (selected) {
            return 'bg-accent text-white font-medium';
        }

        if (within) {
            return 'bg-accent-soft text-accent-hover';
        }

        return outside
            ? 'text-ink-muted/50 hover:bg-canvas'
            : 'text-ink-soft hover:bg-accent-soft hover:text-accent-hover';
    };

    /* The first day of a month, then whole weeks from the Sunday before it, so the grid
       always starts on Sunday and always shows six rows. */
    const monthGrid = (month) => {
        const first = new Date(anchor.getFullYear(), anchor.getMonth() + month, 1);
        const gridStart = new Date(first.getFullYear(), first.getMonth(), 1 - first.getDay());
        const rows = [];

        for (let week = 0; week < 6; week++) {
            const cells = [];

            for (let day = 0; day < 7; day++) {
                const date = new Date(gridStart.getFullYear(), gridStart.getMonth(), gridStart.getDate() + week * 7 + day);

                cells.push(
                    `<td><button type="button" data-day="${iso(date)}" class="mx-auto flex size-8 items-center justify-center rounded-admin text-[13px] tabular-nums transition-colors focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none ${classes(date, first.getMonth(), start, end)}">${date.getDate()}</button></td>`,
                );
            }

            rows.push(`<tr>${cells.join('')}</tr>`);
        }

        return `<div>
            <p class="label-micro text-center text-ink-muted">${monthNames[first.getMonth()] ?? ''} ${first.getFullYear()}</p>
            <table class="mt-2 w-full border-collapse">
                <thead><tr>${weekdays.map((name) => `<th scope="col" class="label-micro py-1.5 font-normal text-ink-muted">${name}</th>`).join('')}</tr></thead>
                <tbody>${rows.join('')}</tbody>
            </table>
        </div>`;
    };

    const render = () => {
        monthsHost.innerHTML = monthGrid(0) + monthGrid(1);

        summary.textContent = start === null
            ? anyLabel
            : (sameDay(start, end) || end === null ? pretty(start) : `${pretty(start)} → ${pretty(end)}`);
    };

    const write = () => {
        fromField.value = start === null ? '' : iso(start);
        toField.value = start === null || end === null ? '' : iso(end);
        changed = true;
    };

    monthsHost.addEventListener('click', (event) => {
        const day = event.target.closest('[data-day]');

        if (! day) {
            return;
        }

        const picked = parse(day.dataset.day);

        if (opened === null) {
            /* First click picks the start and keeps the panel open. */
            start = picked;
            end = picked;
            opened = picked;
        } else {
            /* Second click: the same day again is one day, another day opens a range. */
            start = picked < opened ? picked : opened;
            end = picked < opened ? opened : picked;
            opened = null;
            rangePicker.open = false;
        }

        write();
        render();
    });

    rangePicker.querySelector('[data-range-prev]')?.addEventListener('click', () => {
        anchor = new Date(anchor.getFullYear(), anchor.getMonth() - 1, 1);
        render();
    });

    rangePicker.querySelector('[data-range-next]')?.addEventListener('click', () => {
        anchor = new Date(anchor.getFullYear(), anchor.getMonth() + 1, 1);
        render();
    });

    rangePicker.querySelector('[data-range-clear]')?.addEventListener('click', () => {
        start = null;
        end = null;
        opened = null;
        rangePicker.open = false;

        write();
        render();
    });

    /* The range is applied when the panel closes: the list is a server-rendered page, so
       applying it means asking for it. */
    rangePicker.addEventListener('toggle', () => {
        if (rangePicker.open) {
            render();

            return;
        }

        opened = null;

        if (changed) {
            changed = false;
            rangeForm?.requestSubmit();
        }
    });

    rangePicker.hidden = false;
    render();
}

/*
 * The customer behind a phone number. The name is filled only when the field is empty,
 * so a number typed for a new person never overwrites what the staff member wrote.
 */
const customerPhone = document.querySelector('[data-customer-phone]');
const customerKnown = document.querySelector('[data-customer-known]');
const customerName = document.querySelector('[data-customer-name]');
const customerAddress = document.querySelector('[data-customer-address]');

if (customerPhone && customerKnown) {
    const ordersOutput = customerKnown.querySelector('[data-customer-orders]');
    const lastOutput = customerKnown.querySelector('[data-customer-last]');
    const addressList = document.querySelector('[data-customer-addresses]');
    const addressPanel = document.querySelector('[data-address-panel]');
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    let lastLookup = '';

    /* The field opens the list; picking one writes it in and closes it. Nothing extra sits
       above the field asking to be chosen before the field has been touched. */
    const showAddresses = () => {
        if (addressPanel && addressList && ! addressList.hidden) {
            addressPanel.hidden = false;
        }
    };

    const hideAddresses = () => {
        if (addressPanel) {
            addressPanel.hidden = true;
        }
    };

    customerAddress?.addEventListener('focus', showAddresses);
    customerAddress?.addEventListener('click', showAddresses);

    customerAddress?.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            hideAddresses();
        }
    });

    addressPanel?.addEventListener('click', (event) => {
        const suggestion = event.target.closest('[data-address-suggestion]');

        if (! suggestion) {
            return;
        }

        customerAddress.value = suggestion.dataset.addressSuggestion ?? '';
        hideAddresses();
        customerAddress.focus();
    });

    document.addEventListener('click', (event) => {
        if (! addressPanel || addressPanel.hidden) {
            return;
        }

        if (addressPanel.contains(event.target) || event.target === customerAddress) {
            return;
        }

        hideAddresses();
    });

    /* The server renders `15 Oct 2026`, so the lookup writes the same shape. */
    const formatDate = (iso) => {
        if (!iso) {
            return '—';
        }

        const date = new Date(iso);

        return `${String(date.getDate()).padStart(2, '0')} ${months[date.getMonth()]} ${date.getFullYear()}`;
    };

    const renderAddresses = (addresses) => {
        if (! addressList || ! addressPanel) {
            return;
        }

        addressList.hidden = addresses.length === 0;
        addressPanel.hidden = true;
        addressPanel.innerHTML = '';

        addresses.forEach((address) => {
            const suggestion = document.createElement('button');

            suggestion.type = 'button';
            suggestion.dataset.addressSuggestion = address;
            suggestion.className = 'block w-full px-3 py-2 text-left text-[13px] leading-relaxed text-ink-soft transition-colors hover:bg-accent-soft hover:text-ink focus-visible:bg-accent-soft focus-visible:outline-none';
            suggestion.textContent = address;

            addressPanel.append(suggestion);
        });

        /* The last address is very likely this one, so it is offered rather than asked for. */
        if (customerAddress.value.trim() === '' && addresses.length > 0) {
            customerAddress.value = addresses[0];
        }
    };

    const renderCustomer = (data) => {
        /* A box that says "0 previous orders" is a box that should not be there. */
        customerKnown.hidden = ! data.found || (data.order_count ?? 0) === 0;

        if (! data.found) {
            return;
        }

        ordersOutput.textContent = String(data.order_count);
        lastOutput.textContent = formatDate(data.last_order_at);

        if (customerName.value.trim() === '') {
            customerName.value = data.name ?? '';
        }

        renderAddresses(data.addresses ?? []);
    };

    const lookupCustomer = async () => {
        const phone = customerPhone.value.trim();

        if (phone === '' || phone === lastLookup) {
            return;
        }

        lastLookup = phone;

        try {
            const response = await fetch(
                `${customerPhone.dataset.customerLookup}?phone=${encodeURIComponent(phone)}`,
                { headers: { Accept: 'application/json' } },
            );

            if (response.ok) {
                renderCustomer(await response.json());
            }
        } catch {
            /* The number is still a number: a lookup that fails only means the form asks
               for the name and the address by hand. */
        }
    };

    customerPhone.addEventListener('change', lookupCustomer);
    customerPhone.addEventListener('blur', lookupCustomer);
}

/*
 * The coupon code generator. A code is a thing to invent, so the field carries the tool
 * that invents one: eight characters, upper-cased, in an alphabet with no pair that reads
 * as the other.
 */
const couponCodeField = document.querySelector('[data-coupon-code-field]');

if (couponCodeField) {
    const input = couponCodeField.querySelector('[data-coupon-code]');

    couponCodeField.querySelector('[data-coupon-generate]')?.addEventListener('click', () => {
        const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        let code = '';

        for (let index = 0; index < 8; index++) {
            code += alphabet[Math.floor(Math.random() * alphabet.length)];
        }

        input.value = code;
        input.focus();
    });
}

/*
 * The coupon's discount fields. Only the ones the chosen type reads are shown: a percentage
 * carries a cap, a flat amount does not, and free delivery carries neither. The hidden ones
 * are cleared on save, so what the form shows is what the coupon holds.
 */
const discountFields = document.querySelector('[data-discount-fields]');

if (discountFields) {
    const typeField = discountFields.querySelector('[data-discount-type]');
    const valueLabel = discountFields.querySelector('label[for="discount_value"]');

    const applyDiscount = () => {
        const chosen = typeField.value;

        discountFields.querySelector('[data-discount-field="value"]').hidden = chosen === 'free_delivery';
        discountFields.querySelector('[data-discount-field="max"]').hidden = chosen !== 'percentage';
        discountFields.querySelector('[data-discount-field="min"]').hidden = chosen === 'free_delivery';
        valueLabel.textContent = chosen === 'flat' ? discountFields.dataset.amountLabel : discountFields.dataset.percentLabel;
    };

    typeField.addEventListener('change', applyDiscount);
    applyDiscount();
}

/*
 * The coupon scope picker. `scope` says which set is being chosen; the dialog lists the
 * products or categories a search finds, and what is picked rides back as removable chips
 * over hidden inputs. Both sets are remembered, so switching scope back restores the picks.
 */
const couponScope = document.querySelector('[data-coupon-scope]');

if (couponScope) {
    const select = couponScope.querySelector('[data-scope-select]');
    const picker = couponScope.querySelector('[data-scope-picker]');
    const openButton = couponScope.querySelector('[data-scope-open]');
    const chips = couponScope.querySelector('[data-scope-chips]');
    const chipTemplate = couponScope.querySelector('[data-scope-chip]');
    const dialog = document.querySelector('[data-scope-dialog]');
    const title = dialog.querySelector('[data-scope-title]');
    const search = dialog.querySelector('[data-scope-search]');
    const results = dialog.querySelector('[data-scope-results]');

    const picked = { products: new Map(), categories: new Map() };
    let type = 'products';

    /* What the coupon already points at, read off the chips the server rendered. */
    couponScope.querySelectorAll('[data-scope-chip-item]').forEach((item) => {
        const set = item.dataset.type === 'categories' ? picked.categories : picked.products;

        set.set(item.dataset.id, item.querySelector('[data-scope-chip-label]').textContent.trim());
    });

    const activeType = () => (select.value === 'categories' ? 'categories' : 'products');
    const inputName = (which) => (which === 'categories' ? 'category_ids[]' : 'product_ids[]');

    const renderChips = () => {
        chips.replaceChildren(...[...picked[type]].map(([id, label]) => {
            const node = chipTemplate.content.firstElementChild.cloneNode(true);
            const hidden = node.querySelector('input');

            node.dataset.type = type;
            node.dataset.id = id;
            node.querySelector('[data-scope-chip-label]').textContent = label;
            hidden.name = inputName(type);
            hidden.value = id;

            return node;
        }));
    };

    const render = () => {
        type = activeType();
        picker.hidden = select.value === 'all';
        openButton.textContent = type === 'categories' ? couponScope.dataset.categoryLabel : couponScope.dataset.productLabel;
        renderChips();
    };

    const markPicked = () => {
        results.querySelectorAll('[data-scope-option]').forEach((option) => {
            const on = picked[type].has(option.dataset.id);

            option.setAttribute('aria-pressed', on ? 'true' : 'false');
            option.classList.toggle('border-accent', on);
            option.classList.toggle('bg-accent-soft', on);
            option.classList.toggle('text-accent-hover', on);
        });
    };

    const loadOptions = async () => {
        const params = new URLSearchParams({ type, search: search.value.trim() });

        try {
            const response = await fetch(`${dialog.dataset.optionsUrl}?${params}`, { headers: { Accept: 'application/json' } });

            if (! response.ok) {
                return;
            }

            const data = await response.json();

            results.replaceChildren(...data.options.map((option) => {
                const button = document.createElement('button');

                button.type = 'button';
                button.dataset.scopeOption = '';
                button.dataset.id = String(option.id);
                button.dataset.label = option.label;
                button.className = 'flex w-full items-center justify-between gap-3 rounded-admin border border-line px-3 py-2 text-left text-[13px] text-ink transition-colors hover:border-accent focus-visible:ring-2 focus-visible:ring-accent focus-visible:outline-none';

                const label = document.createElement('span');
                label.className = 'min-w-0 truncate';
                label.textContent = option.label;

                button.append(label);

                if (option.meta) {
                    const meta = document.createElement('span');
                    meta.className = 'shrink-0 font-mono text-[12px] text-ink-muted';
                    meta.textContent = option.meta;

                    button.append(meta);
                }

                return button;
            }));

            markPicked();
        } catch {
            /* The dialog keeps what it already lists. */
        }
    };

    openButton.addEventListener('click', () => {
        type = activeType();
        title.textContent = type === 'categories' ? couponScope.dataset.categoryLabel : couponScope.dataset.productLabel;
        search.value = '';
        dialog.showModal();
        loadOptions();
        search.focus();
    });

    select.addEventListener('change', render);

    chips.addEventListener('click', (event) => {
        const remove = event.target.closest('[data-scope-remove]');

        if (! remove) {
            return;
        }

        picked[type].delete(remove.closest('[data-scope-chip-item]').dataset.id);
        renderChips();
    });

    results.addEventListener('click', (event) => {
        const option = event.target.closest('[data-scope-option]');

        if (! option) {
            return;
        }

        if (picked[type].has(option.dataset.id)) {
            picked[type].delete(option.dataset.id);
        } else {
            picked[type].set(option.dataset.id, option.dataset.label);
        }

        markPicked();
        renderChips();
    });

    /* Typing is not a question per keystroke. */
    let typing = null;

    search.addEventListener('input', () => {
        window.clearTimeout(typing);
        typing = window.setTimeout(loadOptions, 250);
    });

    dialog.querySelector('[data-scope-close]')?.addEventListener('click', () => dialog.close());

    render();
}

/*
 * The General Settings tabs. Four panels of one form; the open one is the tab the URL
 * names (`?tab=theme`), so a tab can be linked and Back still leaves the page. The server
 * already renders the open panel, so nothing here runs on load.
 */
const settingsForm = document.querySelector('[data-settings-form]');

if (settingsForm) {
    const tablist = settingsForm.querySelector('[role="tablist"]');
    const tabs = Array.from(tablist.querySelectorAll('[role="tab"]'));
    const panels = tabs.map((tab) => document.getElementById(tab.getAttribute('aria-controls')));

    const selectTab = (key, focus) => {
        tabs.forEach((tab, index) => {
            const on = tab.dataset.tab === key;

            tab.setAttribute('aria-selected', on ? 'true' : 'false');
            tab.tabIndex = on ? 0 : -1;
            tab.classList.toggle('text-ink', on);
            tab.classList.toggle('text-ink-muted', ! on);
            panels[index].hidden = ! on;

            const underline = tab.querySelector('[data-tab-underline]');

            if (underline) {
                underline.hidden = ! on;
            }

            if (on && focus) {
                tab.focus();
            }
        });

        /* The hidden field is what a save returns to. */
        const field = settingsForm.querySelector('[data-tab-field]');

        if (field) {
            field.value = key;
        }

        const url = new URL(window.location.href);

        url.searchParams.set('tab', key);
        window.history.replaceState(null, '', url);
    };

    tabs.forEach((tab) => tab.addEventListener('click', () => selectTab(tab.dataset.tab, false)));

    tablist.addEventListener('keydown', (event) => {
        if (! ['ArrowLeft', 'ArrowRight'].includes(event.key)) {
            return;
        }

        event.preventDefault();

        const current = tabs.findIndex((tab) => tab.getAttribute('aria-selected') === 'true');
        const step = event.key === 'ArrowRight' ? 1 : -1;
        const next = (current + step + tabs.length) % tabs.length;

        selectTab(tabs[next].dataset.tab, true);
    });
}

/*
 * The theme colours. A picker for the eye and a HEX for the hand, each keeping the other
 * in step, and a preview that shows what the two make together — including whether the
 * button's own label still reads on the colour.
 */
const colorPreview = document.querySelector('[data-color-preview]');

if (colorPreview) {
    const ink = getComputedStyle(document.documentElement).getPropertyValue('--color-ink').trim() || '#101413';
    const isHex = (value) => /^#[0-9a-fA-F]{6}$/.test(value.trim());
    const readableOn = (hex) => {
        const [red, green, blue] = [1, 3, 5].map((offset) => parseInt(hex.slice(offset, offset + 2), 16));

        return (0.2126 * red + 0.7152 * green + 0.0722 * blue) / 255 > 0.6 ? ink : '#ffffff';
    };

    document.querySelectorAll('[data-color-pair]').forEach((pair) => {
        const picker = pair.querySelector('[data-color-input]');
        const hex = pair.querySelector('[data-color-hex]');
        const which = hex.name === 'secondary_color' ? 'secondary' : 'primary';

        const paint = (value) => {
            const swatch = colorPreview.querySelector(`[data-preview-swatch="${which}"]`);

            if (swatch) {
                swatch.style.background = value;
            }

            if (which === 'primary') {
                const button = colorPreview.querySelector('[data-preview-button]');

                if (button) {
                    button.style.background = value;
                    button.style.color = readableOn(value);
                }
            }
        };

        picker.addEventListener('input', () => {
            hex.value = picker.value;
            paint(picker.value);
        });

        hex.addEventListener('input', () => {
            if (isHex(hex.value)) {
                picker.value = hex.value;
                paint(hex.value);
            }
        });
    });
}

/*
 * The SEO meta lengths, counted as they are typed, turning red past the length a search
 * result shows.
 */
document.querySelectorAll('[data-counter-for]').forEach((counter) => {
    const field = document.querySelector(`[name="${counter.dataset.counterFor}"]`);
    const max = Number(counter.dataset.counterMax);

    const count = () => {
        const length = (field?.value ?? '').length;

        counter.textContent = `${length} / ${max}`;
        counter.classList.toggle('text-danger', length > max);
        counter.classList.toggle('text-ink-muted', length <= max);
    };

    field?.addEventListener('input', count);
    count();
});

/*
 * The order list's print selection. The tick-boxes and the two buttons reach a sibling form
 * rather than a wrapping one, because every row already holds its own delete form and a
 * form inside a form is dropped by the parser along with everything after it.
 *
 * The bar answers a selection, so it only exists while there is one; the box in the table's
 * heading is what takes the whole page.
 */
const printBar = document.querySelector('[data-print-bar]');

if (printBar) {
    const boxes = () => Array.from(document.querySelectorAll('[data-order-checkbox]'));
    const countLabel = printBar.querySelector('[data-selected-count]');
    const invoiceButton = printBar.querySelector('[data-print-invoice]');
    const stickerButton = printBar.querySelector('[data-print-sticker]');
    const selectAllBox = document.querySelector('[data-select-all-box]');

    const renderSelection = () => {
        const all = boxes();
        const chosen = all.filter((box) => box.checked).length;

        printBar.hidden = chosen === 0;

        countLabel.textContent = chosen === 0
            ? (printBar.dataset.noneLabel ?? '')
            : (printBar.dataset.countLabel ?? ':count').replace(':count', String(chosen));

        [invoiceButton, stickerButton].forEach((button) => {
            if (button) {
                button.disabled = chosen === 0;
            }
        });

        if (selectAllBox) {
            selectAllBox.checked = chosen > 0 && chosen === all.length;
            selectAllBox.indeterminate = chosen > 0 && chosen < all.length;
        }
    };

    document.addEventListener('change', (event) => {
        if (event.target.closest('[data-order-checkbox]')) {
            renderSelection();
        }
    });

    selectAllBox?.addEventListener('change', () => {
        boxes().forEach((box) => {
            box.checked = selectAllBox.checked;
        });

        renderSelection();
    });

    printBar.querySelector('[data-clear-selection]')?.addEventListener('click', () => {
        boxes().forEach((box) => {
            box.checked = false;
        });

        renderSelection();
    });

    renderSelection();
}

/*
 * The order row's overflow menu. The table scrolls sideways inside its own box, and a box
 * that scrolls clips what is absolutely placed within it, so the panel is pinned to the
 * viewport instead: it stays whole on the last row and the first. It opens downward, and
 * upward when that is where the room is.
 */
document.querySelectorAll('[data-floating-menu]').forEach((menu) => {
    const panel = menu.querySelector(':scope > div');
    const summary = menu.querySelector(':scope > summary');

    menu.addEventListener('toggle', () => {
        if (! menu.open || ! panel || ! summary) {
            return;
        }

        const rect = summary.getBoundingClientRect();
        const roomBelow = window.innerHeight - rect.bottom - 16;
        const roomAbove = rect.top - 16;
        const flip = panel.offsetHeight > roomBelow && roomAbove > roomBelow;
        const room = flip ? roomAbove : roomBelow;

        panel.style.position = 'fixed';
        panel.style.right = `${Math.max(8, document.documentElement.clientWidth - rect.right)}px`;
        panel.style.marginTop = '0';

        /* Only a panel with nowhere to go is allowed to scroll: kept whole otherwise, so
           nothing inside it has to be reached by scrolling. */
        panel.style.overflowY = panel.offsetHeight > room ? 'auto' : 'visible';
        panel.style.maxHeight = panel.offsetHeight > room ? `${room}px` : 'none';

        if (flip) {
            panel.style.top = 'auto';
            panel.style.bottom = `${window.innerHeight - rect.top + 8}px`;
        } else {
            panel.style.bottom = 'auto';
            panel.style.top = `${rect.bottom + 8}px`;
        }
    });
});

/*
 * A panel pinned to the viewport cannot follow the list under it, so scrolling or resizing
 * the page puts it away. A scroll inside the panel is its own business, not a move.
 */
const putAwayFloatingMenus = (event) => {
    document.querySelectorAll('[data-floating-menu][open]').forEach((menu) => {
        if (menu.contains(event.target)) {
            return;
        }

        menu.open = false;
    });
};

window.addEventListener('scroll', putAwayFloatingMenus, true);
window.addEventListener('resize', putAwayFloatingMenus);

/*
 * The row's quick actions. One comment box and one history panel serve the whole list: the
 * row that opened them says which order is meant, so twenty rows do not carry twenty forms.
 */
const commentDialog = document.querySelector('[data-comment-dialog]');
const historyDialog = document.querySelector('[data-history-dialog]');

document.addEventListener('click', (event) => {
    const comment = event.target.closest('[data-comment-open]');

    if (comment && commentDialog) {
        const form = commentDialog.querySelector('[data-comment-form]');
        const box = commentDialog.querySelector('textarea[name="comment"]');

        form.action = comment.dataset.commentUrl;
        commentDialog.querySelector('[data-comment-subject]').textContent = comment.dataset.commentSubject ?? '';
        box.value = '';

        commentDialog.showModal();
        box.focus();

        return;
    }

    if (event.target.closest('[data-comment-close]')) {
        commentDialog?.close();

        return;
    }

    const history = event.target.closest('[data-history-open]');

    if (history && historyDialog) {
        // The steps live with the order's own actions, so this works whether the order is
        // shown as a table row or as the card a phone gets.
        const source = history.closest('[data-order-actions]')?.querySelector('[data-history-source]');
        const list = historyDialog.querySelector('[data-history-list]');
        const empty = historyDialog.querySelector('[data-history-empty]');
        const steps = source ? Array.from(source.content.children) : [];

        list.replaceChildren(...steps.map((step) => step.cloneNode(true)));
        list.hidden = steps.length === 0;
        empty.hidden = steps.length > 0;
        historyDialog.querySelector('[data-history-subject]').textContent = history.dataset.historySubject ?? '';

        historyDialog.showModal();

        return;
    }

    if (event.target.closest('[data-history-close]')) {
        historyDialog?.close();
    }
});

/* A comment the server refused comes back with the order it belongs to, so the box reopens
   on it rather than on nothing. */
if (commentDialog?.dataset.reopenUrl) {
    commentDialog.querySelector('[data-comment-form]').action = commentDialog.dataset.reopenUrl;
    commentDialog.querySelector('[data-comment-subject]').textContent = commentDialog.dataset.reopenSubject ?? '';
    commentDialog.showModal();
}

/*
 * A print sheet opens the browser's own print dialog the moment it is ready: opening the
 * sheet is what printing means here, and the sheet carries a button to send it again.
 */
if (document.querySelector('[data-auto-print]')) {
    document.querySelector('[data-print-button]')?.addEventListener('click', () => window.print());

    window.addEventListener('load', () => window.print());
}

/*
 * The dashboard's two charts. Chart.js is imported only on the page that has charts, so its
 * chunk is never downloaded anywhere else — the shape the description editor already uses.
 *
 * Every colour, and the font, come from the console's own custom properties rather than
 * being written here as hexes: a chart that cannot disagree with the page it sits on is the
 * whole point, and the library's own greys would read as a foreign object on this sheet.
 */
const dashboardPayload = document.querySelector('[data-dashboard-payload]');

if (dashboardPayload) {
    const payload = JSON.parse(dashboardPayload.textContent);
    const palette = getComputedStyle(document.documentElement);
    const token = (name) => palette.getPropertyValue(name).trim();
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* Minor units as money, the way every other figure in the console is written. */
    const money = (minor) => (minor / 100).toFixed(2);

    import('chart.js/auto')
        .then(({ default: Chart }) => {
            Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
            Chart.defaults.color = token('--color-ink-muted');

            const axis = {
                grid: { color: token('--color-line'), drawTicks: false },
                border: { color: token('--color-line-strong') },
                ticks: { padding: 8, font: { size: 11 } },
            };

            const tooltip = {
                backgroundColor: token('--color-surface'),
                titleColor: token('--color-ink'),
                bodyColor: token('--color-ink-soft'),
                borderColor: token('--color-line'),
                borderWidth: 1,
                cornerRadius: 4,
                padding: 10,
                titleFont: { size: 12, weight: '600' },
                bodyFont: { size: 12 },
            };

            const animation = still ? false : { duration: 320 };

            /* A phone's chart is a third of a desk's wide, so it says less: fewer ticks and
               no axis titles. The legend above already names the two series, and the axis
               titles would take the width the line needs. */
            const narrow = window.innerWidth < 640;
            const tickLimit = narrow ? 4 : 8;
            const showTitles = ! narrow;

            const line = document.querySelector('[data-chart-revenue]');

            if (line) {
                new Chart(line, {
                    type: 'line',
                    data: {
                        labels: payload.series.labels,
                        datasets: [
                            {
                                label: payload.labels.revenue,
                                data: payload.series.revenue,
                                yAxisID: 'money',
                                borderColor: token('--color-accent'),
                                backgroundColor: token('--color-accent-soft'),
                                borderWidth: 1.5,
                                fill: true,
                                tension: 0.25,
                                pointRadius: 0,
                                pointHitRadius: 12,
                            },
                            {
                                label: payload.labels.orders,
                                data: payload.series.orders,
                                yAxisID: 'count',
                                borderColor: token('--color-ink-soft'),
                                borderWidth: 1.5,
                                borderDash: [4, 3],
                                fill: false,
                                tension: 0.25,
                                pointRadius: 0,
                                pointHitRadius: 12,
                            },
                        ],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation,
                        interaction: { mode: 'index', intersect: false },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                ...tooltip,
                                callbacks: {
                                    title: (items) => payload.series.axis[items[0]?.dataIndex] ?? '',
                                    label: (item) => (item.dataset.yAxisID === 'money'
                                        ? `${item.dataset.label} ${money(item.parsed.y)}`
                                        : `${item.dataset.label} ${item.parsed.y}`),
                                },
                            },
                        },
                        scales: {
                            x: {
                                ...axis,
                                ticks: {
                                    ...axis.ticks,
                                    maxTicksLimit: tickLimit,
                                    maxRotation: 0,
                                    autoSkip: true,
                                    callback: (value, index) => payload.series.axis[index] ?? value,
                                },
                            },
                            money: {
                                ...axis,
                                position: 'left',
                                beginAtZero: true,
                                title: { display: showTitles, text: payload.labels.revenue, font: { size: 11 } },
                                ticks: { ...axis.ticks, callback: (value) => money(value).replace(/\.00$/, '') },
                            },
                            count: {
                                ...axis,
                                position: 'right',
                                beginAtZero: true,
                                grid: { display: false },
                                title: { display: showTitles, text: payload.labels.orders, font: { size: 11 } },
                                ticks: { ...axis.ticks, precision: 0 },
                            },
                        },
                    },
                });
            }

            const doughnut = document.querySelector('[data-chart-status]');

            if (doughnut) {
                new Chart(doughnut, {
                    type: 'doughnut',
                    data: {
                        labels: payload.slices.map((slice) => slice.label),
                        datasets: [{
                            data: payload.slices.map((slice) => slice.value),
                            backgroundColor: payload.slices.map((slice) => token(slice.token)),
                            borderColor: token('--color-surface'),
                            borderWidth: 2,
                        }],
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '68%',
                        animation,
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                ...tooltip,
                                displayColors: true,
                                boxWidth: 8,
                                boxHeight: 8,
                            },
                        },
                    },
                });
            }

            /* The picture is up: the totals underneath it were a cover, not a caption. */
            document.querySelectorAll('[data-chart-cover]').forEach((cover) => cover.remove());
        })
        .catch((error) => {
            /* The cover stays. The range's totals are already on the page, so a chart that
               never arrives costs the picture and nothing else — but it does not fail in
               silence, because a chart nobody can diagnose is a chart nobody can fix. */
            console.error('The dashboard charts could not be drawn.', error);
        });
}

/*
 * The tracking integration's platform drives the rest of the form. The identity field is
 * the pixel, the measurement or the container depending on the platform, and only two of
 * the four platforms carry a credential at all, so the label, the shape of the field and
 * the credential block all follow the select. What is hidden here is cleared on the
 * server, so a platform that cannot hold a token never keeps one.
 */
const trackingForm = document.querySelector('[data-tracking-form]');

if (trackingForm) {
    const platform = trackingForm.querySelector('[data-platform-select]');
    const identifierLabel = trackingForm.querySelector('label[for="identifier"]');
    const identifierInput = trackingForm.querySelector('[data-identifier-input]');
    const tokenLabel = trackingForm.querySelector('label[for="access_token"]');

    const readMap = (value, fallback) => {
        try {
            return JSON.parse(value);
        } catch {
            return fallback;
        }
    };

    const identifierLabels = readMap(trackingForm.dataset.identifierLabels, {});
    const tokenLabels = readMap(trackingForm.dataset.tokenLabels, {});
    const placeholders = readMap(trackingForm.dataset.identifierPlaceholders, {});
    const serverSidePlatforms = readMap(trackingForm.dataset.serverSidePlatforms, []);

    const applyPlatform = () => {
        const chosen = platform.value;
        const serverSide = serverSidePlatforms.includes(chosen);

        identifierLabel.textContent = identifierLabels[chosen] ?? '';
        identifierInput.placeholder = placeholders[chosen] ?? '';

        if (tokenLabel) {
            tokenLabel.textContent = tokenLabels[chosen] ?? '';
        }

        trackingForm.querySelectorAll('[data-server-side-only]').forEach((block) => {
            block.hidden = ! serverSide;
        });
    };

    platform.addEventListener('change', applyPlatform);
    applyPlatform();
}

/* Every <select> in the console is a Select2: the filters, the order's status, the pagination
   size, the courier and Pathao's three address lists. One pass at load covers the page, and
   the lists that arrive later are filled through the same widget. */
const statusInput = document.querySelector('#status');
const courierBlock = document.querySelector('[data-courier-block]');

const courierSelect = courierBlock?.querySelector('[data-courier-select]');
const pathaoFields = courierBlock?.querySelector('[data-pathao-fields]');
const manualFields = courierBlock?.querySelector('[data-manual-fields]');
const citySelect = courierBlock?.querySelector('[data-city]');
const zoneSelect = courierBlock?.querySelector('[data-zone]');
const areaSelect = courierBlock?.querySelector('[data-area]');
const courierNote = courierBlock?.querySelector('[data-courier-note]');

const enhanceSelects = async () => {
    // jQuery and Select2 are fetched here rather than imported at the top of the file: a
    // picker that fails to load must not take the console's other behaviour down with it.
    if (! window.jQuery) {
        const { default: jquery } = await import('jquery');

        window.jQuery = window.$ = jquery;
    }

    // Select2's CommonJS build exports a factory, not a side effect: under Vite it must be
    // called with the window and the jQuery it should attach to. A second call is a no-op.
    if (! window.jQuery.fn.select2) {
        const module = await import('select2');

        if (typeof module.default === 'function') {
            module.default(window, window.jQuery);
        }
    }

    document.querySelectorAll('select').forEach((select) => {
        if (select.dataset.enhanced === 'yes' || select.closest('[data-select2-skip]')) {
            return;
        }

        select.dataset.enhanced = 'yes';

        window.$(select).select2({
            width: '100%',
            // A short list of statuses does not need a search box; a list of cities does,
            // and any list can ask for one with data-search="always".
            minimumResultsForSearch: select.dataset.search === 'always' ? 0 : 12,
            placeholder: select.dataset.placeholder ?? '',
        });
    });
};

const fill = (select, rows) => {
    if (! select) {
        return;
    }

    // The native select is the source of truth; Select2 only mirrors it, so a picker that
    // has not loaded yet changes nothing about what the form will submit.
    select.innerHTML = '';

    // Select2 shows its placeholder over an empty first option, so one is always written.
    select.append(new Option('', '', false, false));
    rows.forEach((row) => select.append(new Option(row.name, String(row.id), false, false)));

    select.value = '';
};

const choose = (select, value) => {
    if (! select) {
        return;
    }

    select.value = value === null || value === undefined ? '' : String(value);

    // A plain `change` is what Select2's adapter listens to; a namespaced one never reaches
    // it, so the widget would keep showing the list it read before the options changed.
    if (window.jQuery) {
        window.jQuery(select).trigger('change');
    }
};

const setBusy = (select, isBusy) => {
    if (select) {
        select.disabled = isBusy;
    }
};

const load = async (select, url, selected) => {
    if (! select || ! courierBlock) {
        return;
    }

    setBusy(select, true);

    try {
        const response = await fetch(url, { headers: { Accept: 'application/json' } });
        const body = await response.json();

        if (! response.ok) {
            throw new Error(body.message ?? 'The courier could not be reached.');
        }

        fill(select, body.data ?? []);
        choose(select, selected ?? '');

        if (courierNote) {
            const empty = (body.data ?? []).length === 0;

            // An empty answer is a fact about the courier, not a blank field to stare at.
            courierNote.textContent = 'The courier returned nothing for that choice.';
            courierNote.hidden = ! empty;
        }
    } catch (error) {
        fill(select, []);

        if (courierNote) {
            courierNote.textContent = error.message;
            courierNote.hidden = false;
        }
    } finally {
        setBusy(select, false);
    }
};

const clear = (select) => {
    fill(select, []);
    choose(select, '');
};

const syncStatus = () => {
    if (! courierBlock) {
        return;
    }

    // A parcel has a courier once it is confirmed, and keeps it when it ships.
    const status = statusInput?.value ?? '';

    courierBlock.hidden = status !== 'confirmed' && status !== 'shipped';
};

const syncCourier = () => {
    if (! courierBlock) {
        return;
    }

    const driver = courierSelect?.selectedOptions[0]?.dataset.driver ?? '';
    const isPathao = driver === 'pathao';

    if (pathaoFields) {
        pathaoFields.hidden = ! isPathao;
    }

    if (manualFields) {
        manualFields.hidden = driver !== 'manual';
    }

    if (courierNote) {
        courierNote.hidden = true;
    }

    if (isPathao && citySelect && ! citySelect.dataset.loaded) {
        citySelect.dataset.loaded = '1';

        load(citySelect, courierBlock.dataset.citiesUrl, citySelect.dataset.selected);
    }
};

statusInput?.addEventListener('change', syncStatus);
courierSelect?.addEventListener('change', syncCourier);

citySelect?.addEventListener('change', () => {
    clear(zoneSelect);
    clear(areaSelect);

    if (! citySelect.value || ! courierBlock) {
        return;
    }

    const url = courierBlock.dataset.zonesUrl.replace('__CITY__', citySelect.value);

    load(zoneSelect, url, zoneSelect?.dataset.selected);
});

zoneSelect?.addEventListener('change', () => {
    clear(areaSelect);

    if (! zoneSelect.value || ! courierBlock) {
        return;
    }

    const url = courierBlock.dataset.areasUrl.replace('__ZONE__', zoneSelect.value);

    load(areaSelect, url, areaSelect?.dataset.selected);
});

enhanceSelects().then(() => {
    if (! window.jQuery) {
        return;
    }

    // Select2 does not hand a native `change` to the page: a pick moves the value and stops
    // there. The console relays its own selection events into one, so the courier block's
    // handlers — and any other listener on the page — see the pick the way HTML promises.
    [statusInput, courierSelect, citySelect, zoneSelect].forEach((select) => {
        if (! select) {
            return;
        }

        window.jQuery(select).on('select2:select select2:unselect select2:clear', () => {
            select.dispatchEvent(new Event('change'));
        });
    });
});

syncStatus();
syncCourier();

/* Bulk actions: the ticked boxes belong to the print form, so their ids are copied into the
   bulk form at the moment it is sent. Without this the browser would post an empty list. */
const bulkForm = document.getElementById('orders-bulk');

if (bulkForm) {
    bulkForm.addEventListener('submit', () => {
        bulkForm.querySelectorAll('[data-mirrored-id]').forEach((input) => input.remove());

        document.querySelectorAll('[data-order-checkbox]:checked').forEach((box) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'ids[]';
            input.value = box.value;
            input.dataset.mirroredId = 'yes';
            bulkForm.append(input);
        });
    });
}
