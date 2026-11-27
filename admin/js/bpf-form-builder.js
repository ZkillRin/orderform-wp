(() => {
    'use strict';

    const root = document.getElementById('bpf-editor');
    const form = document.getElementById('bpf-builder-form');
    const schemaSource = document.getElementById('bpf-schema-source');
    const list = document.getElementById('bpf-builder-canvas');
    const titleEditor = document.getElementById('bpf-form-title');
    const purchaseEnabled = document.getElementById('bpf-purchase-enabled');
    const purchaseFields = document.getElementById('bpf-purchase-fields');
    const tripPrice = document.getElementById('bpf-trip-price');
    const productsEnabled = document.getElementById('bpf-products-enabled');
    const catalogEnabled = document.getElementById('bpf-catalog-enabled');
    const catalogFields = document.getElementById('bpf-catalog-fields');
    const catalogTitle = document.getElementById('bpf-catalog-title');
    const catalogPosition = document.getElementById('bpf-catalog-position');
    const catalogItemsBox = document.getElementById('bpf-catalog-items');
    const catalogAddButton = document.getElementById('bpf-catalog-add');
    const descriptionEditor = document.getElementById('bpf-form-description');

    if (
    !root ||
    !form ||
    !schemaSource ||
    !list ||
    !titleEditor ||
    !descriptionEditor ||
    !purchaseEnabled ||
    !purchaseFields ||
    !tripPrice ||
    !productsEnabled ||
    !catalogEnabled ||
    !catalogFields ||
    !catalogTitle ||
    !catalogPosition ||
    !catalogItemsBox ||
    !catalogAddButton
) {
    return;
}

    let schema;

    try {
        schema = JSON.parse(schemaSource.value);
    } catch {
        window.alert('No se pudo cargar la estructura del formulario.');
        return;
    }

    const config = {
        formId: root.dataset.formId || '',
        status: root.dataset.status || 'draft',
        publishNonce: root.dataset.publishNonce || '',
        publicUrl: root.dataset.publicUrl || '',
        previewCss: root.dataset.previewCss || (window.BPFBuilder && window.BPFBuilder.previewCssUrl) || '',
        endpoint: form.getAttribute('action') || '',
    };

    const STATUS_LABELS = {
        draft: 'Borrador',
        published: 'Publicado',
        closed: 'Cerrado',
        archived: 'Archivado',
    };

    const TYPES = {
        short_text: { name: 'Texto corto', hint: 'Una respuesta breve en una línea', icon: 'text' },
         email: { name: 'Correo electrónico', hint: 'Solicitar una dirección de correo electrónico', icon: 'text' },
        paragraph: { name: 'Párrafo', hint: 'Una respuesta larga con varias líneas', icon: 'paragraph' },
        multiple_choice: { name: 'Opción múltiple', hint: 'Elegir una sola opción', icon: 'radio' },
        checkboxes: { name: 'Casillas de verificación', hint: 'Elegir una o varias opciones', icon: 'check' },
        dropdown: { name: 'Lista desplegable', hint: 'Elegir una opción de una lista', icon: 'chevron' },
        file_upload: { name: 'Subir archivo', hint: 'Adjuntar una imagen o un documento', icon: 'upload' },
        medical_conditions: { name: 'Condiciones médicas', hint: 'Pregunta lista con enfermedades y nivel de protocolo', icon: 'medical' },
    };

    const MEDICAL_QUESTION = {
        label: 'Especificar si se cuenta con alguna de las siguientes enfermedades',
        options: [
            'Hipertensión',
            'Diabetes',
            'Epilepsia',
            'Problemas cardiacos',
            'Lesiones de columna',
            'Enfermedades neuronales',
            'Otro tratamiento',
            'Ninguna',
        ],
    };

    const CHOICE_TYPES = ['multiple_choice', 'checkboxes', 'dropdown'];
    const TEXT_TYPES = ['short_text','email', 'paragraph'];

    const allowedSizes = ['bpf-text-xs', 'bpf-text-sm', 'bpf-text-md', 'bpf-text-lg', 'bpf-text-xl', 'bpf-text-2xl'];

    const SIZE_OPTIONS = [
        ['', 'Normal'],
        ['bpf-text-xs', '12 px'],
        ['bpf-text-sm', '14 px'],
        ['bpf-text-md', '16 px'],
        ['bpf-text-lg', '18 px'],
        ['bpf-text-xl', '24 px'],
        ['bpf-text-2xl', '32 px'],
    ];

    const imageSizes = [25, 50, 75, 100];
    const allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx'];

    const ICONS = {
        text: '<path d="M5 7V5h14v2M12 5v14M9 19h6"/>',
        paragraph: '<path d="M4 6h16M4 10h16M4 14h16M4 18h10"/>',
        radio: '<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3" fill="currentColor"/>',
        check: '<rect x="4" y="4" width="16" height="16" rx="3"/><path d="M8 12l3 3 5-6"/>',
        chevron: '<rect x="3" y="6" width="18" height="12" rx="3"/><path d="M9 11l3 3 3-3"/>',
        upload: '<path d="M12 16V5M7.5 9.5L12 5l4.5 4.5M5 19h14"/>',
        undo: '<path d="M9 14L4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 010 11H11"/>',
        redo: '<path d="M15 14l5-5-5-5"/><path d="M20 9H9.5a5.5 5.5 0 000 11H13"/>',
        eye: '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        trash: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 12h10l1-12M9 7V4h6v3"/>',
        copy: '<rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V6a2 2 0 012-2h9"/>',
        up: '<path d="M6 15l6-6 6 6"/>',
        down: '<path d="M6 9l6 6 6-6"/>',
        grip: '<circle cx="9" cy="6" r="1.4" fill="currentColor"/><circle cx="15" cy="6" r="1.4" fill="currentColor"/><circle cx="9" cy="12" r="1.4" fill="currentColor"/><circle cx="15" cy="12" r="1.4" fill="currentColor"/><circle cx="9" cy="18" r="1.4" fill="currentColor"/><circle cx="15" cy="18" r="1.4" fill="currentColor"/>',
        plus: '<path d="M12 5v14M5 12h14"/>',
        medical: '<rect x="4" y="4" width="16" height="16" rx="3"/><path d="M12 8v8M8 12h8"/>',
        close: '<path d="M6 6l12 12M18 6L6 18"/>',
        image: '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.5"/><path d="M21 16l-5-5-8 8"/>',
        back: '<path d="M15 6l-6 6 6 6"/>',
        external: '<path d="M14 5h5v5M19 5l-8 8M18 14v4a1 1 0 01-1 1H6a1 1 0 01-1-1V7a1 1 0 011-1h4"/>',
        size: '<path d="M4 19l5-13 5 13M6 14h6M15 19l3-8 3 8M16 17h4"/>',
        desktop: '<rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/>',
        mobile: '<rect x="7" y="3" width="10" height="18" rx="2"/><path d="M11 18h2"/>',
    };

    const icon = (name, size = 18) => {
        const span = document.createElement('span');

        span.className = 'bpf-icon';
        span.innerHTML = `<svg width="${size}" height="${size}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${ICONS[name] || ''}</svg>`;

        return span;
    };

    const createId = (prefix) => {
        const id = window.crypto && typeof window.crypto.randomUUID === 'function'
            ? window.crypto.randomUUID()
            : `${Date.now()}-${Math.random().toString(36).slice(2)}`;

        return `${prefix}_${id.replace(/-/g, '')}`;
    };

    const escapeHtml = (value) => {
        return String(value || '').replace(/[&<>"']/g, (character) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;',
        })[character]);
    };

    const el = (tag, className, text) => {
        const element = document.createElement(tag);

        if (className) {
            element.className = className;
        }

        if (text !== undefined) {
            element.textContent = text;
        }

        return element;
    };

    const iconButton = (name, label, onClick, className = '') => {
        const button = el('button', `bpf-icon-button ${className}`.trim());

        button.type = 'button';
        button.title = label;
        button.setAttribute('aria-label', label);
        button.appendChild(icon(name, 16));

        if (onClick) {
            button.addEventListener('click', onClick);
        }

        return button;
    };

    const getImageSizeClass = (image) => {
        return Array.from(image.classList).find((className) =>
            /^bpf-image-(25|50|75|100)$/.test(className)
        ) || 'bpf-image-50';
    };

    const cleanRichText = (content) => {
        const parsed = new DOMParser().parseFromString(String(content || ''), 'text/html');

        const allowedTags = ['STRONG', 'B', 'EM', 'I', 'U', 'BR', 'P', 'SPAN', 'A', 'UL', 'OL', 'LI', 'IMG'];

        const cleanNode = (node) => {
            if (node.nodeType === Node.TEXT_NODE) {
                return document.createTextNode(node.textContent);
            }

            if (node.nodeType !== Node.ELEMENT_NODE) {
                return document.createDocumentFragment();
            }

            const tag = node.tagName.toUpperCase();

            if (!allowedTags.includes(tag)) {
                const fragment = document.createDocumentFragment();

                Array.from(node.childNodes).forEach((child) => {
                    fragment.appendChild(cleanNode(child));
                });

                return fragment;
            }

            const element = document.createElement(tag.toLowerCase());

            if (tag === 'SPAN') {
                element.className = Array.from(node.classList)
                    .filter((className) => allowedSizes.includes(className))
                    .join(' ');
            }

            if (tag === 'A') {
                const href = node.getAttribute('href') || '';

                try {
                    const url = new URL(href, window.location.origin);

                    if (['http:', 'https:', 'mailto:'].includes(url.protocol)) {
                        element.setAttribute('href', href);
                    }
                } catch {
                    return document.createDocumentFragment();
                }

                if (node.getAttribute('target') === '_blank') {
                    element.setAttribute('target', '_blank');
                    element.setAttribute('rel', 'noopener noreferrer');
                }
            }

            if (tag === 'IMG') {
                const src = node.getAttribute('src') || '';

                try {
                    const url = new URL(src, window.location.origin);

                    if (!['http:', 'https:'].includes(url.protocol)) {
                        return document.createDocumentFragment();
                    }

                    element.setAttribute('src', url.href);
                } catch {
                    return document.createDocumentFragment();
                }

                element.setAttribute('alt', node.getAttribute('alt') || '');
                element.classList.add('bpf-content-image');
                element.classList.add(getImageSizeClass(node));
                element.setAttribute('loading', 'lazy');

                return element;
            }

            Array.from(node.childNodes).forEach((child) => {
                element.appendChild(cleanNode(child));
            });

            return element;
        };

        const output = document.createElement('div');

        Array.from(parsed.body.childNodes).forEach((node) => {
            output.appendChild(cleanNode(node));
        });

        return output.innerHTML;
    };

    const getPlainText = (editor) => {
        const clone = editor.cloneNode(true);

        clone.querySelectorAll('br').forEach((lineBreak) => lineBreak.replaceWith(' '));
        clone.querySelectorAll('img').forEach((image) => image.remove());

        return clone.textContent.replace(/\s+/g, ' ').trim();
    };

    const getDisplayQuestionLabel = (question) => {
        const legacyLabels = {
            'Short answer question': 'Pregunta de texto corto',
            'Paragraph question': 'Pregunta de párrafo',
            'Multiple choice question': 'Pregunta de opción múltiple',
            'Checkbox question': 'Pregunta de casillas de verificación',
            'Dropdown question': 'Pregunta de lista desplegable',
            'File upload question': 'Pregunta para adjuntar un archivo',
        };

        return legacyLabels[question.label] || question.label || 'Pregunta sin título';
    };

    const getDisplayOptionLabel = (option) => {
        const label = option.label || '';
        const match = label.match(/^Option\s+(\d+)$/i);

        return match ? `Opción ${match[1]}` : label;
    };

    schema.sections = Array.isArray(schema.sections) ? schema.sections : [];
    schema.settings = schema.settings || {};
    schema.settings.rich_text = schema.settings.rich_text || {};
    schema.settings.purchase = (
    schema.settings.purchase &&
    typeof schema.settings.purchase === 'object'
)
    ? schema.settings.purchase
    : {
        enabled: false,
        price: '',
    };

    purchaseEnabled.checked = Boolean(schema.settings.purchase.enabled);
    tripPrice.value = schema.settings.purchase.price ?? '';
        purchaseFields.hidden = !purchaseEnabled.checked;

    schema.settings.products = (
        schema.settings.products &&
        typeof schema.settings.products === 'object'
    )
        ? schema.settings.products
        : { enabled: false };

    productsEnabled.checked = Boolean(schema.settings.products.enabled);

    // ---- Lista de precios

    const normalizeCatalog = (raw) => {
        const data = raw && typeof raw === 'object' ? raw : {};

        return {
            enabled: Boolean(data.enabled),
            position: data.position === 'bottom' ? 'bottom' : 'top',
            title: typeof data.title === 'string' ? data.title : '',
            items: (Array.isArray(data.items) ? data.items : []).map((item) => ({
                id: item && item.id ? String(item.id) : createId('price'),
                name: item && item.name ? String(item.name) : '',
                price: item && item.price !== undefined && item.price !== null ? String(item.price) : '',
                discount: item && item.discount !== undefined && item.discount !== null
                    ? String(item.discount)
                    : '',
            })),
        };
    };

    let catalog = normalizeCatalog(schema.settings.catalog);

    const CATALOG_MAX_ITEMS = 50;

    const renderCatalog = () => {
        catalogItemsBox.replaceChildren();

        catalog.items.forEach((item) => {
            const row = el('div', 'bpf-catalog-row');

            const name = el('input', 'bpf-catalog-name');
            name.type = 'text';
            name.maxLength = 160;
            name.placeholder = 'Ej. Camisa Camino Turquesa';
            name.value = item.name;
            name.setAttribute('aria-label', 'Nombre del artículo');
            name.addEventListener('input', () => {
                item.name = name.value;
                markChanged();
            });

            const price = el('input', 'bpf-catalog-price');
            price.type = 'number';
            price.min = '0';
            price.step = '0.01';
            price.placeholder = '700';
            price.value = item.price;
            price.setAttribute('aria-label', 'Precio');
            price.addEventListener('input', () => {
                item.price = price.value;
                markChanged();
            });

            const original = el('input', 'bpf-catalog-original');
            original.type = 'number';
            original.min = '0';
            original.step = '0.01';
            original.placeholder = '200 (opcional)';
            original.value = item.discount;
            original.setAttribute('aria-label', 'Descuento (MXN)');
            original.addEventListener('input', () => {
                item.discount = original.value;
                markChanged();
            });

            const remove = iconButton('trash', 'Eliminar artículo', () => {
                beforeChange();
                catalog.items = catalog.items.filter((candidate) => candidate.id !== item.id);
                renderCatalog();
                markChanged();
            }, 'is-danger');

            row.append(name, price, original, remove);
            catalogItemsBox.appendChild(row);
        });

        catalogAddButton.disabled = catalog.items.length >= CATALOG_MAX_ITEMS;
    };

    const syncCatalogControls = () => {
        catalogEnabled.checked = catalog.enabled;
        catalogFields.hidden = !catalog.enabled;
        catalogTitle.value = catalog.title;
        catalogPosition.value = catalog.position;
        renderCatalog();
    };

    syncCatalogControls();

    const questions = schema.sections.flatMap((section) =>
        Array.isArray(section.questions) ? section.questions : []
    );

    questions.forEach((question) => {
        question.settings = question.settings && typeof question.settings === 'object' ? question.settings : {};
        question.required = Boolean(question.required);
    });

    const sectionId = (schema.sections[0] && schema.sections[0].id) || createId('section');

    const makeQuestion = (requestedType) => {
        const isMedical = requestedType === 'medical_conditions';
        const type = isMedical ? 'checkboxes' : requestedType;

        const question = {
            id: createId('question'),
            type,
            label: isMedical ? MEDICAL_QUESTION.label : '',
            label_html: '',
            description: '',
            description_html: '',
            required: false,
            settings: {},
        };

        if (type === 'short_text') {
            question.settings = { placeholder: '', max_length: 255 };
        }

        if (type === 'email') {
    question.settings = { placeholder: '' };
}

        if (type === 'paragraph') {
            question.settings = { placeholder: '', max_length: 5000 };
        }

        if (CHOICE_TYPES.includes(type)) {
            question.settings = {
                options: [
                    { id: createId('option'), label: 'Opción 1', label_html: '' },
                    { id: createId('option'), label: 'Opción 2', label_html: '' },
                ],
            };
        }

        if (isMedical) {
            question.required = true;
            question.settings = {
                options: MEDICAL_QUESTION.options.map((label) => ({
                    id: createId('option'),
                    label,
                    label_html: '',
                })),
            };
        }

        if (type === 'file_upload') {
            question.settings = {
                allowed_extensions: [...allowedExtensions],
                max_files: 1,
                max_file_size_mb: 10,
            };
        }

        return question;
    };

    const indexOf = (id) => questions.findIndex((question) => question.id === id);
    const findQuestion = (id) => questions.find((question) => question.id === id) || null;
    const blockOf = (id) => list.querySelector(`.bpf-q[data-question-id="${id}"]`);

    let selectedId = null;
    let revision = 0;
    let dirty = false;
    let saving = false;
    let savePending = false;
    let saveTimer = null;
    let commitTimer = null;
    let validationProblem = '';
    let failure = '';
    let lastSnapshot = '';

    const undoStack = [];
    const redoStack = [];

    const autosave = () => config.status === 'draft';

    const toastBox = el('div', 'bpf-toasts');
    toastBox.setAttribute('aria-live', 'polite');
    root.appendChild(toastBox);

    const toast = (message, options = {}) => {
        const item = el('div', `bpf-toast${options.type === 'error' ? ' is-error' : ''}`);

        item.appendChild(el('span', 'bpf-toast-text', message));

        if (options.action) {
            const action = el('button', 'bpf-toast-action', options.action.label);

            action.type = 'button';
            action.addEventListener('click', () => {
                options.action.onClick();
                item.remove();
            });

            item.appendChild(action);
        }

        toastBox.appendChild(item);

        while (toastBox.children.length > 3) {
            toastBox.firstChild.remove();
        }

        window.setTimeout(() => item.remove(), options.duration || 4500);
    };

    const savedRanges = new WeakMap();

    const saveRange = (editor) => {
        const selection = window.getSelection();

        if (
            selection &&
            selection.rangeCount &&
            editor.contains(selection.getRangeAt(0).commonAncestorContainer)
        ) {
            savedRanges.set(editor, selection.getRangeAt(0).cloneRange());
        }
    };

    const notifyInput = (editor) => {
        editor.dispatchEvent(new Event('input', { bubbles: true }));
    };

    const unwrapSizes = (container) => {
        container.querySelectorAll('span').forEach((span) => {
            if (Array.from(span.classList).some((className) => allowedSizes.includes(className))) {
                span.replaceWith(...Array.from(span.childNodes));
            }
        });
    };

    let selectedImage = null;
    let imageToolbar = null;
    let activeEditor = null;
    let textToolbar = null;
    let sizeMenu = null;
    let toolbarAnchorTop = null;
    let toolbarPointer = null;
    let positionFrame = 0;
    let movingImage = null;

    const bindEditor = (editor, options = {}) => {
        const multiline = Boolean(options.multiline);

        editor.addEventListener('input', () => {
            if (
                editor.innerHTML !== '' &&
                !editor.querySelector('img') &&
                editor.textContent.trim() === ''
            ) {
                editor.innerHTML = '';
            }

            if (options.onChange) {
                options.onChange(editor);
            }
        });

        editor.addEventListener('paste', (event) => {
            event.preventDefault();

            const clipboard = event.clipboardData || window.clipboardData;
            const text = clipboard ? clipboard.getData('text/plain') || '' : '';

            if (!document.execCommand) {
                return;
            }

            if (multiline) {
                document.execCommand('insertHTML', false, escapeHtml(text).replace(/\r?\n/g, '<br>'));
            } else {
                document.execCommand('insertText', false, text.replace(/\s*\r?\n\s*/g, ' '));
            }
        });

        editor.addEventListener('keydown', (event) => {
            if (event.key !== 'Enter' || event.isComposing) {
                return;
            }

            event.preventDefault();

            if (multiline) {
                if (document.execCommand) {
                    document.execCommand('insertLineBreak');
                }

                return;
            }

            if (options.onEnter) {
                options.onEnter(editor);
            }
        });

        ['mouseup', 'keyup', 'focusin'].forEach((eventName) => {
            editor.addEventListener(eventName, (event) => {
                saveRange(editor);

                if (event.type === 'mouseup') {
                    toolbarPointer = { x: event.clientX, y: event.clientY };

                    window.setTimeout(() => {
                        if (activeEditor === editor) {
                            positionTextToolbar(true);
                        }
                    }, 0);
                } else if (activeEditor === editor && event.type !== 'focusin') {
                    positionTextToolbar(false);
                }
            });
        });
    };

    const createRich = (options) => {
        const editor = el('div', `bpf-rich-editor ${options.className || ''}`.trim());

        editor.contentEditable = 'true';
        editor.dataset.placeholder = options.placeholder || '';
        editor.dataset.allowImage = options.allowImage ? '1' : '';
        editor.setAttribute('role', 'textbox');
        editor.setAttribute('aria-label', options.ariaLabel || options.placeholder || 'Texto');
        editor.innerHTML = cleanRichText(options.html);

        bindEditor(editor, options);

        return editor;
    };

    const buildTextToolbar = () => {
        const toolbar = el('div', 'bpf-text-toolbar');

        toolbar.hidden = true;
        toolbar.setAttribute('role', 'toolbar');
        toolbar.setAttribute('aria-label', 'Formato de texto');

        const commandButton = (command, content, label) => {
            const button = el('button', 'bpf-tt-button');

            button.type = 'button';
            button.dataset.command = command;
            button.title = label;
            button.setAttribute('aria-label', label);
            button.appendChild(content);

            return button;
        };

        const bold = el('strong', '', 'B');
        const italic = el('em', '', 'I');
        const underline = el('u', '', 'U');

        toolbar.append(
            commandButton('bold', bold, 'Negrita (Ctrl+B)'),
            commandButton('italic', italic, 'Cursiva (Ctrl+I)'),
            commandButton('underline', underline, 'Subrayado (Ctrl+U)')
        );

        const sizeButton = el('button', 'bpf-tt-button bpf-tt-size');

        sizeButton.type = 'button';
        sizeButton.title = 'Tamaño del texto';
        sizeButton.setAttribute('aria-label', 'Tamaño del texto');
        sizeButton.setAttribute('aria-haspopup', 'true');
        sizeButton.appendChild(icon('size', 16));

        const imageButton = el('button', 'bpf-tt-button bpf-tt-image');

        imageButton.type = 'button';
        imageButton.title = 'Insertar imagen';
        imageButton.setAttribute('aria-label', 'Insertar imagen');
        imageButton.appendChild(icon('image', 16));

        sizeMenu = el('div', 'bpf-size-menu');
        sizeMenu.hidden = true;

        SIZE_OPTIONS.forEach(([value, label]) => {
            const item = el('button', 'bpf-size-item', label);

            item.type = 'button';
            item.dataset.size = value;
            sizeMenu.appendChild(item);
        });

        toolbar.append(el('span', 'bpf-tt-sep'), sizeButton, imageButton, sizeMenu);

        toolbar.addEventListener('mousedown', (event) => {
            event.preventDefault();
        });

        toolbar.addEventListener('click', (event) => {
            if (!activeEditor) {
                return;
            }

            const command = event.target.closest('[data-command]');

            if (command) {
                if (document.execCommand) {
                    document.execCommand(command.dataset.command, false, null);
                }

                updateToolbarState();
                return;
            }

            if (event.target.closest('.bpf-tt-size')) {
                sizeMenu.hidden = !sizeMenu.hidden;
                return;
            }

            const sizeItem = event.target.closest('.bpf-size-item');

            if (sizeItem) {
                applySize(sizeItem.dataset.size);
                sizeMenu.hidden = true;
                return;
            }

            if (event.target.closest('.bpf-tt-image')) {
                openMediaLibrary(activeEditor);
            }
        });

        root.appendChild(toolbar);

        return toolbar;
    };

    const applySize = (className) => {
        const selection = window.getSelection();

        if (!activeEditor || !selection || !selection.rangeCount) {
            return;
        }

        const range = selection.getRangeAt(0);

        if (range.collapsed || !activeEditor.contains(range.commonAncestorContainer)) {
            toast('Selecciona primero el texto que quieres cambiar.');
            return;
        }

        const fragment = range.extractContents();
        const wrapper = document.createElement('div');

        wrapper.appendChild(fragment);
        unwrapSizes(wrapper);

        let inserted;

        if (className && allowedSizes.includes(className)) {
            inserted = document.createElement('span');
            inserted.className = className;
            inserted.append(...Array.from(wrapper.childNodes));
            range.insertNode(inserted);
        } else {
            const nodes = Array.from(wrapper.childNodes);
            const holder = document.createDocumentFragment();

            nodes.forEach((node) => holder.appendChild(node));
            range.insertNode(holder);
            inserted = null;
        }

        if (inserted) {
            const newRange = document.createRange();

            newRange.selectNodeContents(inserted);
            selection.removeAllRanges();
            selection.addRange(newRange);
        }

        notifyInput(activeEditor);
    };

    const updateToolbarState = () => {
        if (!textToolbar || textToolbar.hidden || !document.queryCommandState) {
            return;
        }

        textToolbar.querySelectorAll('[data-command]').forEach((button) => {
            let active = false;

            try {
                active = document.queryCommandState(button.dataset.command);
            } catch {
                active = false;
            }

            button.classList.toggle('is-active', active);
        });
    };

    const barOffset = () => {
        const bar = root.querySelector('.bpf-bar');
        const adminBar = document.getElementById('wpadminbar');

        return (bar ? bar.getBoundingClientRect().bottom : 0) || (adminBar ? adminBar.offsetHeight : 0);
    };

        const rectOfRange = (range) => {
        if (typeof range.getClientRects === 'function') {
            const rects = range.getClientRects();

            if (rects.length) {
                return rects[0];
            }
        }

        if (typeof range.getBoundingClientRect === 'function') {
            return range.getBoundingClientRect();
        }

        return null;
    };

    const caretRect = (editor) => {
        const selection = window.getSelection();

        if (selection && selection.rangeCount) {
            const range = selection.getRangeAt(0);

            if (editor.contains(range.commonAncestorContainer)) {
                if (!range.collapsed) {
                    const selected = rectOfRange(range);

                    if (selected && (selected.width || selected.height)) {
                        return selected;
                    }
                } else {
                    const node = range.startContainer;

                    if (node.nodeType === Node.TEXT_NODE && node.length) {
                        const probe = document.createRange();
                        const offset = range.startOffset;

                        if (offset > 0) {
                            probe.setStart(node, offset - 1);
                            probe.setEnd(node, offset);
                        } else {
                            probe.setStart(node, 0);
                            probe.setEnd(node, 1);
                        }

                        const letter = probe.getBoundingClientRect();

                        if (letter && letter.height) {
                            return letter;
                        }
                    }

                    const direct = rectOfRange(range);

                    if (direct && direct.height) {
                        return direct;
                    }
                }
            }
        }

        if (toolbarPointer) {
            return {
                top: toolbarPointer.y - 10,
                bottom: toolbarPointer.y + 10,
                left: toolbarPointer.x,
                right: toolbarPointer.x,
                width: 0,
                height: 20,
            };
        }

        return editor.getBoundingClientRect();
    };

    const positionTextToolbar = (force = false) => {
        if (!activeEditor || !textToolbar || textToolbar.hidden) {
            return;
        }

        let rect = null;

        try {
            rect = caretRect(activeEditor);
        } catch {
            rect = null;
        }

        if (!rect || !Number.isFinite(rect.top) || !Number.isFinite(rect.left)) {
            rect = activeEditor.getBoundingClientRect();
        }

        const selection = window.getSelection();
        const collapsed = !selection || !selection.rangeCount || selection.getRangeAt(0).collapsed;

        if (
            !force &&
            collapsed &&
            toolbarAnchorTop !== null &&
            Math.abs(rect.top - toolbarAnchorTop) < 6
        ) {
            return;
        }

        toolbarAnchorTop = rect.top;

        const toolbarRect = textToolbar.getBoundingClientRect();

        let top = rect.top - toolbarRect.height - 8;

        if (top < barOffset() + 6) {
            top = rect.bottom + 8;
        }

        const left = Math.max(8, Math.min(rect.left - 12, window.innerWidth - toolbarRect.width - 8));

        textToolbar.style.top = `${top}px`;
        textToolbar.style.left = `${left}px`;
    };

    const showTextToolbar = (editor) => {
        if (!textToolbar) {
            textToolbar = buildTextToolbar();
        }

        activeEditor = editor;
        textToolbar.hidden = false;
        textToolbar.querySelector('.bpf-tt-image').hidden = editor.dataset.allowImage !== '1';
        sizeMenu.hidden = true;

        toolbarAnchorTop = null;
        positionTextToolbar(true);
        updateToolbarState();
    };

    const hideTextToolbar = () => {
        activeEditor = null;
        toolbarAnchorTop = null;

        if (textToolbar) {
            textToolbar.hidden = true;
        }
    };

    const insertImage = (editor, imageData) => {
        if (!editor || !imageData.url) {
            return;
        }

        const image = document.createElement('img');

        image.src = imageData.url;
        image.alt = imageData.alt || '';
        image.className = 'bpf-content-image bpf-image-50';
        image.loading = 'lazy';

        const range = savedRanges.get(editor);
        const selection = window.getSelection();

        editor.focus();

        if (range && editor.contains(range.commonAncestorContainer) && selection) {
            selection.removeAllRanges();
            selection.addRange(range);

            const activeRange = selection.getRangeAt(0);

            activeRange.deleteContents();
            activeRange.insertNode(image);
        } else {
            editor.appendChild(image);
        }

        const newRange = document.createRange();

        newRange.setStartAfter(image);
        newRange.collapse(true);

        if (selection) {
            selection.removeAllRanges();
            selection.addRange(newRange);
        }

        savedRanges.set(editor, newRange.cloneRange());

        notifyInput(editor);
        selectImage(image);
    };

    const openMediaLibrary = (editor, imageToReplace = null) => {
        if (!window.wp || !window.wp.media) {
            toast('No se pudo cargar la biblioteca de medios de WordPress.', { type: 'error' });
            return;
        }

        if (!imageToReplace) {
            saveRange(editor);
        }

        const mediaFrame = window.wp.media({
            title: imageToReplace ? 'Reemplazar imagen' : 'Seleccionar imagen',
            button: { text: imageToReplace ? 'Reemplazar imagen' : 'Insertar imagen' },
            library: { type: 'image' },
            multiple: false,
        });

        mediaFrame.on('select', () => {
            const attachment = mediaFrame.state().get('selection').first().toJSON();

            if (!attachment.url) {
                return;
            }

            if (imageToReplace && imageToReplace.isConnected) {
                imageToReplace.src = attachment.url;
                imageToReplace.alt = attachment.alt || attachment.title || '';

                const owner = imageToReplace.closest('.bpf-rich-editor');

                if (owner) {
                    notifyInput(owner);
                }

                selectImage(imageToReplace);
                return;
            }

            insertImage(editor, {
                url: attachment.url,
                alt: attachment.alt || attachment.title || '',
            });
        });

        mediaFrame.open();
    };

    const createImageToolbar = () => {
        if (imageToolbar) {
            return imageToolbar;
        }

        imageToolbar = el('div', 'bpf-image-toolbar');
        imageToolbar.hidden = true;
        imageToolbar.setAttribute('role', 'toolbar');
        imageToolbar.setAttribute('aria-label', 'Opciones de imagen');

        const sizeGroup = el('div', 'bpf-image-sizes');

        imageSizes.forEach((value) => {
            const button = el('button', 'bpf-image-size', `${value}%`);

            button.type = 'button';
            button.dataset.imageSize = String(value);
            sizeGroup.appendChild(button);
        });

        const replace = el('button', 'bpf-image-action', 'Reemplazar');
        const remove = el('button', 'bpf-image-action is-danger', 'Eliminar');

        replace.type = 'button';
        replace.dataset.imageAction = 'replace';
        remove.type = 'button';
        remove.dataset.imageAction = 'delete';

                const hint = el('span', 'bpf-image-hint');

        hint.append(icon('grip', 14), el('span', '', 'Arrastra para mover'));

        imageToolbar.append(hint, sizeGroup, replace, remove);

        imageToolbar.addEventListener('mousedown', (event) => event.preventDefault());

        imageToolbar.addEventListener('click', (event) => {
            if (!selectedImage) {
                return;
            }

            const sizeButton = event.target.closest('[data-image-size]');
            const action = event.target.closest('[data-image-action]');
            const owner = selectedImage.closest('.bpf-rich-editor');

            if (sizeButton) {
                const percentage = Number(sizeButton.dataset.imageSize);

                selectedImage.classList.remove('bpf-image-25', 'bpf-image-50', 'bpf-image-75', 'bpf-image-100');
                selectedImage.classList.add(`bpf-image-${percentage}`);
                selectedImage.removeAttribute('width');
                selectedImage.removeAttribute('height');

                if (owner) {
                    notifyInput(owner);
                }

                selectImage(selectedImage);
                return;
            }

            if (action && action.dataset.imageAction === 'replace' && owner) {
                openMediaLibrary(owner, selectedImage);
            }

            if (action && action.dataset.imageAction === 'delete') {
                selectedImage.remove();
                hideImageToolbar();

                if (owner) {
                    notifyInput(owner);
                }
            }
        });

        root.appendChild(imageToolbar);

        return imageToolbar;
    };

    const positionImageToolbar = () => {
        if (!selectedImage || !imageToolbar || !selectedImage.isConnected) {
            hideImageToolbar();
            return;
        }

        const rect = selectedImage.getBoundingClientRect();

        imageToolbar.hidden = false;

        const toolbarRect = imageToolbar.getBoundingClientRect();

        let top = rect.top - toolbarRect.height - 10;

        if (top < barOffset() + 6) {
            top = rect.bottom + 10;
        }

        const left = Math.max(10, Math.min(rect.left + rect.width / 2 - toolbarRect.width / 2, window.innerWidth - toolbarRect.width - 10));

        imageToolbar.style.top = `${top}px`;
        imageToolbar.style.left = `${left}px`;
    };

    const selectImage = (image) => {
        if (!image || !image.classList.contains('bpf-content-image')) {
            return;
        }

        if (selectedImage && selectedImage !== image) {
            selectedImage.classList.remove('is-selected');
        }

        selectedImage = image;
        image.classList.add('is-selected');

        const toolbar = createImageToolbar();
        const currentSize = Number(getImageSizeClass(image).replace('bpf-image-', ''));

        toolbar.querySelectorAll('[data-image-size]').forEach((button) => {
            button.classList.toggle('is-active', Number(button.dataset.imageSize) === currentSize);
        });

        positionImageToolbar();
    };

    function hideImageToolbar() {
        if (imageToolbar) {
            imageToolbar.hidden = true;
        }

        if (selectedImage) {
            selectedImage.classList.remove('is-selected');
        }

        selectedImage = null;
    }

    const dropMarker = el('div', 'bpf-image-drop');

    dropMarker.hidden = true;
    root.appendChild(dropMarker);

    const rangeFromPoint = (x, y) => {
        if (typeof document.caretRangeFromPoint === 'function') {
            return document.caretRangeFromPoint(x, y);
        }

        if (typeof document.caretPositionFromPoint === 'function') {
            const position = document.caretPositionFromPoint(x, y);

            if (!position) {
                return null;
            }

            const range = document.createRange();

            range.setStart(position.offsetNode, position.offset);
            range.collapse(true);

            return range;
        }

        return null;
    };

    const editorOf = (node) => {
        const element = node && node.nodeType === Node.ELEMENT_NODE
            ? node
            : (node ? node.parentElement : null);

        return element ? element.closest('.bpf-rich-editor') : null;
    };

    const hideDropMarker = () => {
        dropMarker.hidden = true;
    };

    const showDropMarker = (range) => {
        let rect = rectOfRange(range);

        if (!rect || (!rect.width && !rect.height)) {
            const container = range.startContainer.nodeType === Node.ELEMENT_NODE
                ? range.startContainer
                : range.startContainer.parentElement;

            rect = container ? container.getBoundingClientRect() : null;
        }

        if (!rect) {
            hideDropMarker();
            return;
        }

        dropMarker.hidden = false;
        dropMarker.style.left = `${rect.left}px`;
        dropMarker.style.top = `${rect.top}px`;
        dropMarker.style.height = `${Math.max(rect.height, 18)}px`;
    };

    const endImageDrag = () => {
        if (movingImage) {
            movingImage.classList.remove('is-dragging');
        }

        movingImage = null;
        hideDropMarker();
    };

    const canDropImage = (range, event) => {
        const target = range ? editorOf(range.startContainer) : editorOf(event.target);

        if (!target || target.dataset.allowImage !== '1') {
            return null;
        }

        if (range && movingImage && movingImage.contains(range.startContainer)) {
            return null;
        }

        return target;
    };

    document.addEventListener('dragstart', (event) => {
        const image = event.target.closest
            ? event.target.closest('.bpf-rich-editor img.bpf-content-image')
            : null;

        if (!image) {
            return;
        }

        hideImageToolbar();
        hideTextToolbar();

        movingImage = image;
        image.classList.add('is-dragging');

        if (event.dataTransfer) {
            event.dataTransfer.effectAllowed = 'move';

            try {
                event.dataTransfer.setData('text/plain', ' ');
            } catch {
                // Algunos navegadores no permiten escribir aquí.
            }
        }
    });

    document.addEventListener('dragover', (event) => {
        if (!movingImage) {
            return;
        }

        const range = rangeFromPoint(event.clientX, event.clientY);
        const target = canDropImage(range, event);

        event.preventDefault();

        if (!target) {
            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = 'none';
            }

            hideDropMarker();
            return;
        }

        if (event.dataTransfer) {
            event.dataTransfer.dropEffect = 'move';
        }

        if (range) {
            showDropMarker(range);
        }
    });

    document.addEventListener('drop', (event) => {
        if (!movingImage) {
            return;
        }

        event.preventDefault();

        const image = movingImage;
        const source = image.closest('.bpf-rich-editor');
        const range = rangeFromPoint(event.clientX, event.clientY);
        const target = canDropImage(range, event);

        endImageDrag();

        if (!target) {
            return;
        }

        if (range) {
            range.collapse(true);
            range.insertNode(image);
        } else {
            target.appendChild(image);
        }

        target.normalize();

        if (source && source !== target) {
            notifyInput(source);
        }

        notifyInput(target);
        selectImage(image);
    });

    document.addEventListener('dragend', endImageDrag);

    const countElement = document.getElementById('bpf-question-count');    const undoButton = document.getElementById('bpf-undo');
    const redoButton = document.getElementById('bpf-redo');
    const saveButton = document.getElementById('bpf-save-button');
    const publishButton = document.getElementById('bpf-publish-button');
    const previewButton = document.getElementById('bpf-preview-button');
    const viewLink = document.getElementById('bpf-view-link');
    const statusChip = document.getElementById('bpf-status-chip');
    const saveState = document.getElementById('bpf-save-state');

    const snapshot = () => JSON.stringify({
    title: cleanRichText(titleEditor.innerHTML),
    description: cleanRichText(descriptionEditor.innerHTML),
    questions,
    purchase: {
        enabled: purchaseEnabled.checked,
               price: tripPrice.value,
    },
    products: {
        enabled: productsEnabled.checked,
    },
    catalog,
});
    const updateHistoryButtons = () => {
        if (undoButton) {
            undoButton.disabled = undoStack.length === 0 && snapshot() === lastSnapshot;
        }

        if (redoButton) {
            redoButton.disabled = redoStack.length === 0;
        }
    };

    const commit = () => {
        window.clearTimeout(commitTimer);

        const now = snapshot();

        if (now === lastSnapshot) {
            updateHistoryButtons();
            return;
        }

        undoStack.push(lastSnapshot);

        if (undoStack.length > 100) {
            undoStack.shift();
        }

        lastSnapshot = now;
        redoStack.length = 0;
        updateHistoryButtons();
    };

    const scheduleCommit = () => {
        window.clearTimeout(commitTimer);
        commitTimer = window.setTimeout(commit, 700);
        updateHistoryButtons();
    };

    const refreshStatus = () => {
        let state = 'saved';
        let message = 'Guardado';

        if (saving) {
            state = 'saving';
            message = 'Guardando…';
        } else if (failure) {
            state = 'error';
            message = failure;
        } else if (validationProblem) {
            state = 'error';
            message = validationProblem;
        } else if (dirty) {
            state = 'dirty';
            message = autosave() ? 'Guardando en un momento…' : 'Cambios sin guardar';
        }

        if (saveState) {
            saveState.dataset.state = state;
            saveState.textContent = message;
        }

        if (saveButton) {
            saveButton.disabled = !dirty || saving;
        }
    };

    const validate = () => {
        const issues = [];

        if (!getPlainText(titleEditor)) {
            issues.push({ message: 'Escribe un título para guardar el formulario.' });
        }

        questions.forEach((question) => {
            const settings = question.settings || {};
            const length = Number(settings.max_length);

            if (question.type === 'short_text' && !(length >= 1 && length <= 5000)) {
                issues.push({
                    questionId: question.id,
                    message: 'La longitud máxima debe estar entre 1 y 5000 caracteres.',
                });
            }

            if (question.type === 'paragraph' && !(length >= 1 && length <= 10000)) {
                issues.push({
                    questionId: question.id,
                    message: 'La longitud máxima debe estar entre 1 y 10000 caracteres.',
                });
            }

            if (
                question.type === 'file_upload' &&
                (!Array.isArray(settings.allowed_extensions) || settings.allowed_extensions.length === 0)
            ) {
                issues.push({
                    questionId: question.id,
                    message: 'Permite al menos un tipo de archivo.',
                });
            }
        });

        return issues;
    };

    const showIssues = (issues) => {
        list.querySelectorAll('.bpf-q').forEach((block) => {
            const error = block.querySelector('.bpf-q-error');

            block.classList.remove('has-error');

            if (error) {
                error.textContent = '';
                error.hidden = true;
            }
        });

        titleEditor.classList.remove('has-error');

        issues.forEach((issue) => {
            if (!issue.questionId) {
                titleEditor.classList.add('has-error');
                return;
            }

            const block = blockOf(issue.questionId);
            const error = block ? block.querySelector('.bpf-q-error') : null;

            if (block) {
                block.classList.add('has-error');
            }

            if (error) {
                error.textContent = issue.message;
                error.hidden = false;
            }
        });
    };

    const runValidation = () => {
        const issues = validate();

        showIssues(issues);
        validationProblem = issues.length ? issues[0].message : '';

        return issues;
    };

    const publishIssues = () => {
        const issues = [];

        if (questions.length === 0) {
            issues.push({ message: 'Agrega al menos una pregunta antes de publicar.' });
        }

        questions.forEach((question, index) => {
            const label = question.label ? question.label.trim() : '';

            if (!label) {
                issues.push({
                    questionId: question.id,
                    message: `La pregunta ${index + 1} no tiene texto.`,
                });
            }

            if (CHOICE_TYPES.includes(question.type)) {
                const options = (question.settings.options || []).filter((option) => (option.label || '').trim() !== '');

                if (options.length === 0) {
                    issues.push({
                        questionId: question.id,
                        message: `La pregunta ${index + 1} necesita al menos una opción.`,
                    });
                }
            }
        });

        return issues;
    };

    const markChanged = () => {
        revision += 1;
        dirty = true;
        failure = '';

        runValidation();
        refreshStatus();
        scheduleCommit();

        if (autosave()) {
            scheduleSave(1500);
        }
    };

    const beforeChange = () => {
        commit();
    };

    const afterChange = () => {
        markChanged();
        commit();
    };

    const buildPayload = () => ({
        ...schema,
        settings: {
            ...schema.settings,
            rich_text: {
                ...schema.settings.rich_text,
                title: cleanRichText(titleEditor.innerHTML),
                description: cleanRichText(descriptionEditor.innerHTML),
            },
            purchase: {
    enabled: purchaseEnabled.checked,
    price: tripPrice.value,
},
                        products: {
                enabled: productsEnabled.checked,
            },
            catalog: {
                enabled: catalog.enabled,
                position: catalog.position,
                title: catalog.title.trim(),
                items: catalog.items
                    .filter((item) => item.name.trim() !== '')
                    .map((item) => ({
                        id: item.id,
                        name: item.name.trim(),
                        price: item.price,
                        discount: item.discount,
                    })),
            },
        },
        sections: questions.length
            ? [{
                id: sectionId,
                title: '',
                title_html: '',
                description: '',
                description_html: '',
                questions: questions.map((question) => {
                    const prepared = {
                        ...question,
                        label: question.label && question.label.trim() ? question.label : 'Pregunta sin título',
                        settings: { ...question.settings },
                    };

                    if (TEXT_TYPES.includes(prepared.type)) {
                        prepared.settings.max_length = Number(prepared.settings.max_length);
                    }

                    if (prepared.type === 'file_upload') {
                        prepared.settings.max_files = 1;
                        prepared.settings.max_file_size_mb = 10;
                    }

                    return prepared;
                }),
            }]
            : [],
    });

    const buildSaveData = () => {
        const data = new FormData();
        const nonce = form.querySelector('[name="_wpnonce"]');

        data.append('action', 'bpf_save_schema');
        data.append('form_id', config.formId);
        data.append('_wpnonce', nonce ? nonce.value : '');
        data.append('form_title', getPlainText(titleEditor));
        data.append('form_description', getPlainText(descriptionEditor));
        data.append('schema_json', JSON.stringify(buildPayload()));

        return data;
    };

    function scheduleSave(delay) {
        window.clearTimeout(saveTimer);
        saveTimer = window.setTimeout(() => {
            save();
        }, delay);
    }

    const save = async (options = {}) => {
        window.clearTimeout(saveTimer);

        const issues = runValidation();

        if (issues.length) {
            refreshStatus();

            if (options.announce) {
                toast(issues[0].message, { type: 'error' });
            }

            return false;
        }

        if (saving) {
            savePending = true;
            return false;
        }

        if (!dirty) {
            return true;
        }

        saving = true;
        failure = '';
        refreshStatus();

        const startRevision = revision;

        try {
            const response = await window.fetch(config.endpoint, {
                method: 'POST',
                body: buildSaveData(),
                credentials: 'same-origin',
            });

            const notice = new URL(response.url).searchParams.get('bpf_notice');

            if (!response.ok || notice !== 'schema_saved') {
                throw new Error(notice === 'schema_error' ? 'server' : 'session');
            }

            saving = false;

            if (startRevision === revision) {
                dirty = false;
            }

            refreshStatus();

            if (options.announce) {
                toast('Cambios guardados.');
            }

            if (dirty && (savePending || startRevision !== revision) && autosave()) {
                scheduleSave(300);
            }

            savePending = false;

            return true;
        } catch (error) {
            saving = false;
            savePending = false;

            failure = error.message === 'server'
                ? 'No se pudo guardar. Revisa la configuración de las preguntas.'
                : 'No se pudo guardar. Revisa tu conexión o vuelve a iniciar sesión.';

            refreshStatus();

            if (autosave()) {
                scheduleSave(6000);
            }

            if (options.announce) {
                toast(failure, { type: 'error' });
            }

            return false;
        }
    };

    const applyStatus = (status) => {
        config.status = status;
        root.dataset.status = status;

        if (statusChip) {
            statusChip.textContent = STATUS_LABELS[status] || status;
            statusChip.className = `bpf-chip is-${status}`;
        }

        const isPublic = status === 'published' || status === 'closed';

        if (publishButton) {
            publishButton.hidden = status !== 'draft';
        }

        if (saveButton) {
            saveButton.hidden = status === 'draft';
        }

        if (viewLink) {
            viewLink.hidden = !isPublic;
        }

        refreshStatus();
    };

    const publish = async () => {
        window.clearTimeout(saveTimer);
        commit();

        const issues = publishIssues();

        if (issues.length) {
            showIssues(issues);
            toast(issues[0].message, { type: 'error' });

            if (issues[0].questionId) {
                const block = blockOf(issues[0].questionId);

                if (block && block.scrollIntoView) {
                    block.scrollIntoView({ block: 'center', behavior: 'smooth' });
                }
            }

            return;
        }

        const saved = await save({ announce: false });

        if (!saved) {
            toast('Corrige los errores antes de publicar.', { type: 'error' });
            return;
        }

        if (publishButton) {
            publishButton.disabled = true;
        }

        try {
            const data = new FormData();

            data.append('action', 'bpf_publish_form');
            data.append('form_id', config.formId);
            data.append('_wpnonce', config.publishNonce);

            const response = await window.fetch(config.endpoint, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
            });

            const notice = new URL(response.url).searchParams.get('bpf_notice');

            if (!response.ok || notice !== 'published') {
                throw new Error('publish');
            }

            applyStatus('published');

            toast('Formulario publicado.', {
                action: config.publicUrl
                    ? { label: 'Ver formulario', onClick: () => window.open(config.publicUrl, '_blank', 'noopener') }
                    : undefined,
                duration: 7000,
            });
        } catch {
            toast('No se pudo publicar el formulario. Inténtalo de nuevo.', { type: 'error' });
        }

        if (publishButton) {
            publishButton.disabled = false;
        }
    };

    const undo = () => {
        commit();

        if (!undoStack.length) {
            return;
        }

        redoStack.push(lastSnapshot);
        lastSnapshot = undoStack.pop();
        restore(lastSnapshot);
    };

    const redo = () => {
        if (!redoStack.length) {
            return;
        }

        undoStack.push(lastSnapshot);
        lastSnapshot = redoStack.pop();
        restore(lastSnapshot);
    };

    const restore = (serialized) => {
    const data = JSON.parse(serialized);

    titleEditor.innerHTML = data.title;
    descriptionEditor.innerHTML = data.description;
    questions.splice(0, questions.length, ...data.questions);

    const purchase = data.purchase || {};

    purchaseEnabled.checked = Boolean(purchase.enabled);
    tripPrice.value = purchase.price ?? '';
    purchaseFields.hidden = !purchaseEnabled.checked;

        productsEnabled.checked = Boolean((data.products || {}).enabled);

    catalog = normalizeCatalog(data.catalog);
    syncCatalogControls();

    if (!findQuestion(selectedId)) {
        selectedId = null;
    }

    hideImageToolbar();
    render();
    markChanged();
    updateHistoryButtons();
};

    const selectQuestion = (id) => {
        if (selectedId === id) {
            return;
        }

        selectedId = id;

        list.querySelectorAll('.bpf-q').forEach((block) => {
            block.classList.toggle('is-selected', block.dataset.questionId === id);
        });
    };

    let typeMenu = null;

    const closeTypeMenu = () => {
        if (typeMenu) {
            typeMenu.remove();
            typeMenu = null;
        }
    };

    const openTypeMenu = (anchor, onPick) => {
        closeTypeMenu();

        const menu = el('div', 'bpf-type-menu');

        menu.setAttribute('role', 'menu');

        Object.keys(TYPES).forEach((type) => {
            const item = el('button', 'bpf-type-item');

            item.type = 'button';
            item.setAttribute('role', 'menuitem');
            item.append(icon(TYPES[type].icon, 18), el('span', 'bpf-type-name', TYPES[type].name), el('span', 'bpf-type-hint', TYPES[type].hint));

            item.addEventListener('click', () => {
                closeTypeMenu();
                onPick(type);
            });

            menu.appendChild(item);
        });

        menu.addEventListener('keydown', (event) => {
            const items = Array.from(menu.querySelectorAll('.bpf-type-item'));
            const index = items.indexOf(document.activeElement);

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                items[(index + 1) % items.length].focus();
            }

            if (event.key === 'ArrowUp') {
                event.preventDefault();
                items[(index - 1 + items.length) % items.length].focus();
            }

            if (event.key === 'Escape') {
                event.preventDefault();
                closeTypeMenu();
                anchor.focus();
            }
        });

        root.appendChild(menu);
        typeMenu = menu;

        const anchorRect = anchor.getBoundingClientRect();
        const menuRect = menu.getBoundingClientRect();

        let top = anchorRect.bottom + 8;

        if (top + menuRect.height > window.innerHeight - 8) {
            top = Math.max(barOffset() + 8, anchorRect.top - menuRect.height - 8);
        }

        const left = Math.max(8, Math.min(anchorRect.left + anchorRect.width / 2 - menuRect.width / 2, window.innerWidth - menuRect.width - 8));

        menu.style.top = `${top}px`;
        menu.style.left = `${left}px`;

        const first = menu.querySelector('.bpf-type-item');

        if (first) {
            first.focus();
        }
    };

    const addQuestion = (type, index = questions.length) => {
        beforeChange();

        const question = makeQuestion(type);

        questions.splice(index, 0, question);
        selectedId = question.id;

        afterChange();
        render({ focusId: question.id, scroll: true });
    };

    const duplicateQuestion = (id) => {
        const index = indexOf(id);

        if (index < 0) {
            return;
        }

        beforeChange();

        const copy = JSON.parse(JSON.stringify(questions[index]));

        copy.id = createId('question');

        if (Array.isArray(copy.settings.options)) {
            copy.settings.options.forEach((option) => {
                option.id = createId('option');
            });
        }

        questions.splice(index + 1, 0, copy);
        selectedId = copy.id;

        afterChange();
        render({ focusId: copy.id, scroll: true });
        toast('Pregunta duplicada.');
    };

    const deleteQuestion = (id) => {
        const index = indexOf(id);

        if (index < 0) {
            return;
        }

        beforeChange();

        questions.splice(index, 1);

        if (selectedId === id) {
            selectedId = null;
        }

        afterChange();
        render();

        toast('Pregunta eliminada.', {
            action: { label: 'Deshacer', onClick: undo },
            duration: 6000,
        });
    };

    const moveQuestion = (id, direction, focusSelector) => {
        const from = indexOf(id);
        const to = from + direction;

        if (from < 0 || to < 0 || to >= questions.length) {
            return;
        }

        beforeChange();

        [questions[from], questions[to]] = [questions[to], questions[from]];
        selectedId = id;

        afterChange();
        render({ focusId: id, focusSelector });
    };

    const refreshBlock = (id, focusSelector) => {
        const question = findQuestion(id);
        const current = blockOf(id);

        if (!question || !current) {
            return;
        }

        const fresh = createBlock(question, indexOf(id));

        current.replaceWith(fresh);
        runValidation();

        if (focusSelector) {
            const target = fresh.querySelector(focusSelector);

            if (target) {
                target.focus();

                if (target.isContentEditable && document.execCommand) {
                    document.execCommand('selectAll');
                }
            }
        }
    };

    const addOption = (questionId, afterIndex) => {
        const question = findQuestion(questionId);

        if (!question) {
            return;
        }

        beforeChange();

        const options = question.settings.options;
        const position = typeof afterIndex === 'number' ? afterIndex + 1 : options.length;
        const option = { id: createId('option'), label: `Opción ${options.length + 1}`, label_html: '' };

        options.splice(position, 0, option);

        afterChange();
        refreshBlock(questionId, `[data-option-id="${option.id}"] .bpf-rich-editor`);
    };

    const deleteOption = (questionId, optionId, focusPrevious) => {
        const question = findQuestion(questionId);

        if (!question || question.settings.options.length <= 1) {
            return;
        }

        beforeChange();

        const options = question.settings.options;
        const index = options.findIndex((option) => option.id === optionId);

        options.splice(index, 1);

        afterChange();

        const neighbour = options[Math.max(0, focusPrevious ? index - 1 : index)];

        refreshBlock(questionId, neighbour ? `[data-option-id="${neighbour.id}"] .bpf-rich-editor` : null);
    };

    const createOptions = (question) => {
        const settings = question.settings;

        if (!Array.isArray(settings.options)) {
            settings.options = [];
        }

        const wrap = el('div', 'bpf-options');

        settings.options.forEach((option, index) => {
            const row = el('div', 'bpf-option');

            row.dataset.optionId = option.id;

            const marker = question.type === 'dropdown'
                ? el('span', 'bpf-option-index', `${index + 1}.`)
                : el('span', `bpf-option-marker is-${question.type === 'checkboxes' ? 'square' : 'round'}`);

            const editor = createRich({
                html: option.label_html || escapeHtml(option.label),
                placeholder: `Opción ${index + 1}`,
                ariaLabel: `Opción ${index + 1}`,
                className: 'bpf-option-label',
                onChange: (field) => {
                    option.label = getPlainText(field);
                    option.label_html = cleanRichText(field.innerHTML);
                    markChanged();
                },
                onEnter: () => addOption(question.id, index),
            });

            editor.addEventListener('keydown', (event) => {
                if (
                    event.key === 'Backspace' &&
                    getPlainText(editor) === '' &&
                    settings.options.length > 1
                ) {
                    event.preventDefault();
                    deleteOption(question.id, option.id, true);
                }
            });

            const remove = iconButton('close', 'Eliminar opción', () => deleteOption(question.id, option.id), 'bpf-option-delete');

            remove.disabled = settings.options.length <= 1;

            row.append(marker, editor, remove);
            wrap.appendChild(row);
        });

        const add = el('button', 'bpf-add-option');

        add.type = 'button';
        add.append(icon('plus', 14), el('span', '', 'Agregar opción'));
        add.addEventListener('click', () => addOption(question.id));

        wrap.appendChild(add);

        return wrap;
    };

    const extensionSummary = (question) => {
        const extensions = Array.isArray(question.settings.allowed_extensions)
            ? question.settings.allowed_extensions
            : [];

        return extensions.map((extension) => extension.toUpperCase()).join(' · ');
    };

    const createAnswerArea = (question) => {
        const settings = question.settings;

        if (TEXT_TYPES.includes(question.type)) {
            const ghost = el(
                'div',
                `bpf-ghost bpf-ghost-${question.type}`,
                settings.placeholder || 'Escribe tu respuesta'
            );

            ghost.dataset.ghost = 'placeholder';

            return ghost;
        }

        if (CHOICE_TYPES.includes(question.type)) {
            return createOptions(question);
        }

        const ghost = el('div', 'bpf-ghost bpf-ghost-file');
        const text = el('span', 'bpf-ghost-file-text');

        text.append(
            el('strong', '', 'Los participantes adjuntarán un archivo'),
            el('span', 'bpf-ghost-file-types', extensionSummary(question))
        );

        ghost.append(icon('upload', 22), text);
        ghost.dataset.ghost = 'file';

        return ghost;
    };

    const createField = (labelText, input) => {
        const field = el('label', 'bpf-field');

        field.append(el('span', 'bpf-field-label', labelText), input);

        return field;
    };

    const createSettings = (question, block) => {
        const settings = question.settings;
        const box = el('div', 'bpf-q-settings');
        const meta = el('span', 'bpf-q-type');

        meta.append(icon(TYPES[question.type].icon, 16), el('span', '', TYPES[question.type].name));
        box.appendChild(meta);

        if (TEXT_TYPES.includes(question.type)) {
            const placeholder = document.createElement('input');

            placeholder.type = 'text';
            placeholder.value = settings.placeholder || '';
            placeholder.placeholder = 'Ej. Escribe tu respuesta';
            placeholder.addEventListener('input', () => {
                settings.placeholder = placeholder.value;

                const ghost = block.querySelector('[data-ghost="placeholder"]');

                if (ghost) {
                    ghost.textContent = placeholder.value || 'Escribe tu respuesta';
                }

                markChanged();
            });

            const limit = document.createElement('input');

            limit.type = 'number';
            limit.min = '1';
            limit.max = question.type === 'paragraph' ? '10000' : '5000';
            limit.value = settings.max_length || (question.type === 'paragraph' ? 5000 : 255);
            limit.addEventListener('input', () => {
                settings.max_length = limit.value === '' ? '' : Number(limit.value);
                markChanged();
            });

            const placeholderField = createField('Texto de ayuda', placeholder);
            const limitField = createField('Longitud máxima', limit);

            placeholderField.classList.add('is-wide');
            limitField.classList.add('is-narrow');

            box.append(placeholderField, limitField);
        }

        if (question.type === 'file_upload') {
            const group = el('div', 'bpf-ext-group');

            group.appendChild(el('span', 'bpf-field-label', 'Tipos de archivo permitidos'));

            const chips = el('div', 'bpf-ext-list');

            allowedExtensions.forEach((extension) => {
                const chip = el('button', 'bpf-ext-chip', extension.toUpperCase());
                const isOn = () => (settings.allowed_extensions || []).includes(extension);

                chip.type = 'button';
                chip.setAttribute('aria-pressed', String(isOn()));
                chip.classList.toggle('is-on', isOn());

                chip.addEventListener('click', () => {
                    const current = Array.isArray(settings.allowed_extensions) ? settings.allowed_extensions : [];
                    const next = isOn()
                        ? current.filter((item) => item !== extension)
                        : allowedExtensions.filter((item) => item === extension || current.includes(item));

                    if (next.length === 0) {
                        toast('Deja al menos un tipo de archivo permitido.');
                        return;
                    }

                    settings.allowed_extensions = next;
                    chip.setAttribute('aria-pressed', String(isOn()));
                    chip.classList.toggle('is-on', isOn());

                    const types = block.querySelector('.bpf-ghost-file-types');

                    if (types) {
                        types.textContent = extensionSummary(question);
                    }

                    markChanged();
                });

                chips.appendChild(chip);
            });

            group.append(chips, el('span', 'bpf-field-hint', 'Un archivo por pregunta, de hasta 10 MB.'));
            box.appendChild(group);
        }

        const required = el('label', 'bpf-switch');
        const checkbox = document.createElement('input');

        checkbox.type = 'checkbox';
        checkbox.checked = Boolean(question.required);
        checkbox.addEventListener('change', () => {
            beforeChange();
            question.required = checkbox.checked;
            block.classList.toggle('is-required', checkbox.checked);
            afterChange();
        });

        required.append(checkbox, el('span', 'bpf-switch-track'), el('span', 'bpf-switch-text', 'Obligatoria'));
        box.appendChild(required);

        return box;
    };

    const createBlock = (question, index) => {
        const block = el('article', 'bpf-q');

        block.dataset.questionId = question.id;
        block.dataset.type = question.type;
        block.classList.toggle('is-selected', question.id === selectedId);
        block.classList.toggle('is-required', Boolean(question.required));

        const handle = el('button', 'bpf-q-handle');

        handle.type = 'button';
        handle.title = 'Arrastra para reordenar';
        handle.setAttribute('aria-label', 'Arrastra para reordenar');
        handle.appendChild(icon('grip', 16));
        handle.addEventListener('mousedown', () => {
            block.setAttribute('draggable', 'true');
        });

        const body = el('div', 'bpf-q-body');
        const head = el('div', 'bpf-q-head');

        const label = createRich({
            html: question.label_html || escapeHtml(question.label),
            placeholder: 'Escribe tu pregunta',
            ariaLabel: `Texto de la pregunta ${index + 1}`,
            className: 'bpf-q-label',
            onChange: (field) => {
                question.label = getPlainText(field);
                question.label_html = cleanRichText(field.innerHTML);
                markChanged();
            },
            onEnter: () => {
                const description = block.querySelector('.bpf-q-desc');

                if (description) {
                    description.focus();
                }
            },
        });

        head.append(
            el('span', 'bpf-q-number', String(index + 1)),
            label,
            el('span', 'bpf-q-star', '*')
        );

        const description = createRich({
            html: question.description_html || escapeHtml(question.description),
            placeholder: 'Agrega una descripción o indicación (opcional)',
            ariaLabel: `Descripción de la pregunta ${index + 1}`,
            className: 'bpf-q-desc',
            allowImage: true,
            multiline: true,
            onChange: (field) => {
                question.description = getPlainText(field);
                question.description_html = cleanRichText(field.innerHTML);
                markChanged();
            },
        });

        const error = el('div', 'bpf-q-error');

        error.hidden = true;
        error.setAttribute('role', 'alert');

        body.append(head, description, createAnswerArea(question), error, createSettings(question, block));

        const actions = el('div', 'bpf-q-actions');

        const up = iconButton('up', 'Subir pregunta (Alt+↑)', () => moveQuestion(question.id, -1, '[data-act="up"]'));
        const down = iconButton('down', 'Bajar pregunta (Alt+↓)', () => moveQuestion(question.id, 1, '[data-act="down"]'));

        up.dataset.act = 'up';
        down.dataset.act = 'down';
        up.disabled = index === 0;
        down.disabled = index === questions.length - 1;

        actions.append(
            up,
            down,
            iconButton('copy', 'Duplicar pregunta', () => duplicateQuestion(question.id)),
            iconButton('trash', 'Eliminar pregunta', () => deleteQuestion(question.id), 'is-danger')
        );

        block.append(handle, body, actions);

        return block;
    };

    const createSlot = (index) => {
        const slot = el('div', 'bpf-slot');
        const button = el('button', 'bpf-slot-button');

        button.type = 'button';
        button.title = 'Agregar pregunta aquí';
        button.setAttribute('aria-label', 'Agregar pregunta aquí');
        button.appendChild(icon('plus', 14));
        button.addEventListener('click', () => openTypeMenu(button, (type) => addQuestion(type, index)));

        slot.append(el('span', 'bpf-slot-line'), button);

        return slot;
    };

    const createAddBar = () => {
        const button = el('button', 'bpf-add-bar');

        button.type = 'button';
        button.append(icon('plus', 18), el('span', '', 'Agregar pregunta'));
        button.addEventListener('click', () => openTypeMenu(button, (type) => addQuestion(type)));

        return button;
    };

    const createEmptyState = () => {
        const empty = el('div', 'bpf-empty');

        empty.append(
            el('h2', 'bpf-empty-title', 'Empieza con tu primera pregunta'),
            el('p', 'bpf-empty-text', 'Elige el tipo de respuesta que necesitas. Después podrás cambiar el texto, reordenar y duplicar lo que quieras.')
        );

        const grid = el('div', 'bpf-type-grid');

        Object.keys(TYPES).forEach((type) => {
            const card = el('button', 'bpf-type-card');

            card.type = 'button';
            card.append(
                icon(TYPES[type].icon, 22),
                el('span', 'bpf-type-name', TYPES[type].name),
                el('span', 'bpf-type-hint', TYPES[type].hint)
            );
            card.addEventListener('click', () => addQuestion(type));

            grid.appendChild(card);
        });

        empty.appendChild(grid);

        return empty;
    };

    const render = (options = {}) => {
        list.replaceChildren();

        if (questions.length === 0) {
            list.appendChild(createEmptyState());
        } else {
            questions.forEach((question, index) => {
                list.appendChild(createSlot(index));
                list.appendChild(createBlock(question, index));
            });

            list.appendChild(createAddBar());
        }

        if (countElement) {
            countElement.textContent = questions.length === 1 ? '1 pregunta' : `${questions.length} preguntas`;
        }

        runValidation();
        refreshStatus();

        if (options.focusId) {
            const block = blockOf(options.focusId);
            const target = block ? block.querySelector(options.focusSelector || '.bpf-q-label') : null;

            if (target) {
                target.focus();
            }

            if (block && options.scroll && block.scrollIntoView) {
                block.scrollIntoView({ block: 'center', behavior: 'smooth' });
            }
        }
    };

    let dragId = null;

    const dropLine = el('div', 'bpf-drop-line');

    const dropTarget = (clientY) => {
        const blocks = Array.from(list.querySelectorAll('.bpf-q:not(.is-dragging)'));

        for (const block of blocks) {
            const rect = block.getBoundingClientRect();

            if (clientY < rect.top + rect.height / 2) {
                return block;
            }
        }

        return null;
    };

    const endDrag = () => {
        dragId = null;
        dropLine.remove();
        list.classList.remove('is-sorting');

        list.querySelectorAll('.bpf-q').forEach((block) => {
            block.classList.remove('is-dragging');
            block.removeAttribute('draggable');
        });
    };

    list.addEventListener('dragstart', (event) => {
        const block = event.target.closest ? event.target.closest('.bpf-q') : null;

        if (!block || block.getAttribute('draggable') !== 'true') {
            return;
        }

        dragId = block.dataset.questionId;
        block.classList.add('is-dragging');
        list.classList.add('is-sorting');

        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', dragId);
    });

    list.addEventListener('dragover', (event) => {
        if (!dragId) {
            return;
        }

        event.preventDefault();
        event.dataTransfer.dropEffect = 'move';

        const target = dropTarget(event.clientY);
        const reference = target || list.querySelector('.bpf-add-bar');

        if (dropLine.nextSibling !== reference || !dropLine.parentNode) {
            list.insertBefore(dropLine, reference);
        }
    });

    list.addEventListener('drop', (event) => {
        if (!dragId) {
            return;
        }

        event.preventDefault();

        const target = dropTarget(event.clientY);
        const from = indexOf(dragId);
        const movedId = dragId;

        if (from < 0) {
            endDrag();
            return;
        }

        beforeChange();

        const [moved] = questions.splice(from, 1);
        const to = target
            ? questions.findIndex((question) => question.id === target.dataset.questionId)
            : questions.length;

        questions.splice(to < 0 ? questions.length : to, 0, moved);
        selectedId = movedId;

        endDrag();
        afterChange();
        render();
    });

    list.addEventListener('dragend', endDrag);

    document.addEventListener('mouseup', () => {
        if (!dragId) {
            list.querySelectorAll('.bpf-q[draggable]').forEach((block) => block.removeAttribute('draggable'));
        }
    });

    list.addEventListener('focusin', (event) => {
        const block = event.target.closest ? event.target.closest('.bpf-q') : null;

        if (block) {
            selectQuestion(block.dataset.questionId);
        }
    });

    list.addEventListener('click', (event) => {
        const block = event.target.closest ? event.target.closest('.bpf-q') : null;

        if (block) {
            selectQuestion(block.dataset.questionId);
        }
    });

    root.querySelectorAll('.bpf-cover').forEach((cover) => {
        cover.addEventListener('pointerdown', () => selectQuestion(null));
    });

    bindEditor(titleEditor, {
        multiline: false,
        onChange: markChanged,
        onEnter: () => descriptionEditor.focus(),
    });

    bindEditor(descriptionEditor, {
        multiline: true,
        onChange: markChanged,
    });

    purchaseEnabled.addEventListener('change', () => {
    purchaseFields.hidden = !purchaseEnabled.checked;

    // Compras y carrusel son modos distintos: activar uno apaga el otro.
    if (purchaseEnabled.checked) {
        productsEnabled.checked = false;
    }

    markChanged();
});

tripPrice.addEventListener('input', () => {
    markChanged();
});

    productsEnabled.addEventListener('change', () => {
        if (productsEnabled.checked) {
            purchaseEnabled.checked = false;
            purchaseFields.hidden = true;
        }

        markChanged();
    });

    catalogEnabled.addEventListener('change', () => {
        catalog.enabled = catalogEnabled.checked;
        catalogFields.hidden = !catalog.enabled;

        if (catalog.enabled && catalog.items.length === 0) {
            catalog.items.push({ id: createId('price'), name: '', price: '', discount: '' });
            renderCatalog();
        }

        markChanged();
    });

    catalogTitle.addEventListener('input', () => {
        catalog.title = catalogTitle.value;
        markChanged();
    });

    catalogPosition.addEventListener('change', () => {
        catalog.position = catalogPosition.value === 'bottom' ? 'bottom' : 'top';
        markChanged();
    });

    catalogAddButton.addEventListener('click', () => {
        if (catalog.items.length >= CATALOG_MAX_ITEMS) {
            return;
        }

        beforeChange();
        catalog.items.push({ id: createId('price'), name: '', price: '', discount: '' });
        renderCatalog();

        const inputs = catalogItemsBox.querySelectorAll('.bpf-catalog-name');

        if (inputs.length) {
            inputs[inputs.length - 1].focus();
        }

        markChanged();
    });

    const buildPreviewHtml = () => {
        const titleHtml = cleanRichText(titleEditor.innerHTML);
        const descriptionHtml = cleanRichText(descriptionEditor.innerHTML);
        const titleText = getPlainText(titleEditor) || 'Vista previa del formulario';

        const questionHtml = questions.map((question) => {
            const labelHtml = question.label_html
                ? cleanRichText(question.label_html)
                : escapeHtml(getDisplayQuestionLabel(question));

            const description = question.description_html
                ? cleanRichText(question.description_html)
                : escapeHtml(question.description || '');

            const required = question.required ? 'required' : '';
            const requiredMark = question.required ? '<span class="bpf-preview-required">*</span>' : '';
            const settings = question.settings || {};

            let control = '';

           if (question.type === 'short_text') {
    control = `<input type="text" ${required} maxlength="${Number(settings.max_length) || 255}" placeholder="${escapeHtml(settings.placeholder || 'Escribe tu respuesta')}">`;
} else if (question.type === 'email') {
    control = `<input type="email" ${required} placeholder="${escapeHtml(settings.placeholder || 'correo@ejemplo.com')}">`;
} else if (question.type === 'paragraph') {
    control = `<textarea ${required} maxlength="${Number(settings.max_length) || 5000}" placeholder="${escapeHtml(settings.placeholder || 'Escribe tu respuesta')}"></textarea>`;
} else if (question.type === 'file_upload') {
    const extensions = Array.isArray(settings.allowed_extensions)
        ? settings.allowed_extensions.map((extension) => `.${extension}`).join(',')
        : '.jpg,.jpeg,.png,.webp,.pdf,.doc,.docx';

                control = `<input type="file" ${required} accept="${escapeHtml(extensions)}"><p class="bpf-preview-help">Un archivo · Tamaño máximo: 10 MB</p>`;
            } else if (question.type === 'dropdown') {
                const options = (settings.options || []).map((option) => {
                    const label = option.label_html ? cleanRichText(option.label_html) : escapeHtml(getDisplayOptionLabel(option));

                    return `<option value="${escapeHtml(option.id)}">${label}</option>`;
                }).join('');

                control = `<select ${required}><option value="">Selecciona una opción</option>${options}</select>`;
            } else if (question.type === 'multiple_choice' || question.type === 'checkboxes') {
                const inputType = question.type === 'multiple_choice' ? 'radio' : 'checkbox';

                const options = (settings.options || []).map((option) => {
                    const label = option.label_html ? cleanRichText(option.label_html) : escapeHtml(getDisplayOptionLabel(option));

                    return `<label class="bpf-preview-option"><input type="${inputType}" name="question_${escapeHtml(question.id)}" value="${escapeHtml(option.id)}" ${required && inputType === 'radio' ? 'required' : ''}><span>${label}</span></label>`;
                }).join('');

                control = `<div class="bpf-preview-options">${options}</div>`;
            }

            return `<article class="bpf-preview-question"><div class="bpf-preview-question-heading"><span>${labelHtml}</span>${requiredMark}</div>${description ? `<div class="bpf-preview-description">${description}</div>` : ''}<div class="bpf-preview-control">${control}</div></article>`;
        }).join('');

        const formatMoney = (value) => {
            const number = Number(value);

            return Number.isFinite(number)
                ? number.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                : '';
        };

        const catalogItems = catalog.items.filter((item) => item.name.trim() !== '');

        const catalogHtml = catalog.enabled && catalogItems.length
            ? `<section class="bpf-price-list bpf-price-list--${catalog.position}">${catalog.title.trim() ? `<h2 class="bpf-price-list-title">${escapeHtml(catalog.title.trim())}</h2>` : ''}<ul class="bpf-price-list-items">${catalogItems.map((item) => {
                const hasPrice = item.price !== '' && Number.isFinite(Number(item.price));
                const hasDiscount = hasPrice && item.discount !== '' && Number(item.discount) > 0;
const finalPrice = hasDiscount
    ? Math.max(0, Number(item.price) - Number(item.discount))
    : Number(item.price);

                return `<li class="bpf-price-list-item"><span class="bpf-price-list-name">${escapeHtml(item.name.trim())}</span>${hasPrice ? `<span class="bpf-price-list-values">${hasDiscount ? `<del class="bpf-price-list-old">$${formatMoney(item.price)}</del>` : ''}<strong class="bpf-price-list-current">$${formatMoney(finalPrice)} MXN</strong></span>` : ''}</li>`;
            }).join('')}</ul></section>`
            : '';

        const purchaseSettings = schema.settings && schema.settings.purchase
    ? schema.settings.purchase
    : {};

const purchaseEnabled = Boolean(purchaseSettings.enabled);

const savedSubmitLabel = (schema.settings && schema.settings.submit_label) || '';

const submitLabel = escapeHtml(
    purchaseEnabled
        ? 'Continuar al pago'
        : (!savedSubmitLabel || savedSubmitLabel === 'Submit response'
            ? 'Enviar respuesta'
            : savedSubmitLabel)
);

        return `<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>${escapeHtml(titleText)}</title><link rel="stylesheet" href="${escapeHtml(config.previewCss)}"></head><body class="bpf-preview-page"><main class="bpf-preview-container"><header class="bpf-preview-header"><h1>${titleHtml || escapeHtml(titleText)}</h1><div class="bpf-preview-header-description">${descriptionHtml}</div></header>${catalog.position === 'top' ? catalogHtml : ''}${questionHtml}${catalog.position === 'bottom' ? catalogHtml : ''}<button type="button" class="bpf-preview-submit">${submitLabel}</button></main></body></html>`;
    };

    let previewOverlay = null;
    let previousOverflow = '';

    const closePreview = () => {
        if (!previewOverlay) {
            return;
        }

        previewOverlay.remove();
        previewOverlay = null;
        document.body.style.overflow = previousOverflow;

        if (previewButton) {
            previewButton.focus();
        }
    };

    const openPreview = () => {
        closePreview();
        commit();

        const overlay = el('div', 'bpf-preview-overlay');

        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-label', 'Vista previa del formulario');

        const bar = el('div', 'bpf-preview-bar');
        const devices = el('div', 'bpf-preview-devices');
        const frameWrap = el('div', 'bpf-preview-stage');
        const frame = document.createElement('iframe');

        frame.className = 'bpf-preview-frame';
        frame.title = 'Vista previa del formulario';
        frame.setAttribute('sandbox', '');
        frame.srcdoc = buildPreviewHtml();

        [['desktop', 'Escritorio'], ['mobile', 'Móvil']].forEach(([device, label], position) => {
            const button = el('button', 'bpf-preview-device');

            button.type = 'button';
            button.setAttribute('aria-pressed', String(position === 0));
            button.append(icon(device, 16), el('span', '', label));

            button.addEventListener('click', () => {
                devices.querySelectorAll('.bpf-preview-device').forEach((item) => item.setAttribute('aria-pressed', 'false'));
                button.setAttribute('aria-pressed', 'true');
                frameWrap.classList.toggle('is-mobile', device === 'mobile');
            });

            devices.appendChild(button);
        });

        const close = el('button', 'bpf-btn');

        close.type = 'button';
        close.append(icon('close', 16), el('span', '', 'Cerrar vista previa'));
        close.addEventListener('click', closePreview);

        bar.append(el('strong', 'bpf-preview-title', 'Vista previa'), devices, close);
        frameWrap.appendChild(frame);
        overlay.append(bar, frameWrap);
        root.appendChild(overlay);

        previewOverlay = overlay;
        previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        close.focus();
    };

    document.addEventListener('focusin', (event) => {
        const editor = event.target.closest ? event.target.closest('.bpf-rich-editor') : null;

        if (editor) {
            showTextToolbar(editor);
            return;
        }

        if (!event.target.closest || !event.target.closest('.bpf-text-toolbar')) {
            hideTextToolbar();
        }
    });

    document.addEventListener('focusout', () => {
        window.setTimeout(() => {
            const active = document.activeElement;

            if (!active || !active.closest || !active.closest('.bpf-rich-editor')) {
                hideTextToolbar();
            }
        }, 0);
    });

    document.addEventListener('selectionchange', () => {
        updateToolbarState();

        if (!activeEditor || positionFrame) {
            return;
        }

        positionFrame = window.requestAnimationFrame(() => {
            positionFrame = 0;
            positionTextToolbar();
        });
    });

    document.addEventListener('pointerdown', (event) => {
        if (typeMenu && !event.target.closest('.bpf-type-menu')) {
            closeTypeMenu();
        }
    });

    document.addEventListener('click', (event) => {
        const image = event.target.closest ? event.target.closest('.bpf-rich-editor img.bpf-content-image') : null;

        if (image) {
            event.preventDefault();
            selectImage(image);
            return;
        }

        if (!event.target.closest || !event.target.closest('.bpf-image-toolbar')) {
            hideImageToolbar();
        }

        if (sizeMenu && !event.target.closest('.bpf-text-toolbar')) {
            sizeMenu.hidden = true;
        }
    });

    document.addEventListener('keydown', (event) => {
        const modifier = event.ctrlKey || event.metaKey;
        const key = (event.key || '').toLowerCase();

        if (modifier && key === 's') {
            event.preventDefault();
            save({ announce: true });
            return;
        }

        if (modifier && (key === 'z' || key === 'y')) {
            const inField = event.target.closest && event.target.closest('[contenteditable="true"], input, textarea, select');

            if (inField) {
                return;
            }

            event.preventDefault();

            if (key === 'y' || event.shiftKey) {
                redo();
            } else {
                undo();
            }

            return;
        }

        if (event.key === 'Escape') {
            if (previewOverlay) {
                closePreview();
                return;
            }

            closeTypeMenu();
            hideImageToolbar();
            return;
        }

        if (event.altKey && (event.key === 'ArrowUp' || event.key === 'ArrowDown')) {
            const block = event.target.closest ? event.target.closest('.bpf-q') : null;

            if (block) {
                event.preventDefault();
                moveQuestion(
                    block.dataset.questionId,
                    event.key === 'ArrowUp' ? -1 : 1,
                    '.bpf-q-label'
                );
            }
        }
    });

    window.addEventListener('resize', () => {
        positionTextToolbar();
        positionImageToolbar();
    });

    window.addEventListener('scroll', () => {
        positionTextToolbar();
        positionImageToolbar();
    }, true);

    window.addEventListener('beforeunload', (event) => {
        if (dirty || saving) {
            event.preventDefault();
            event.returnValue = '';
        }
    });

    window.addEventListener('pagehide', () => {
        if (dirty && autosave() && !saving && validate().length === 0 && navigator.sendBeacon) {
            navigator.sendBeacon(config.endpoint, buildSaveData());
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden && dirty && autosave()) {
            save();
        }
    });

    if (undoButton) {
        undoButton.addEventListener('click', undo);
    }

    if (redoButton) {
        redoButton.addEventListener('click', redo);
    }

    if (saveButton) {
        saveButton.addEventListener('click', () => save({ announce: true }));
    }

    if (publishButton) {
        publishButton.addEventListener('click', publish);
    }

    if (previewButton) {
        previewButton.addEventListener('click', openPreview);
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        save({ announce: true });
    });

    root.querySelectorAll('[data-icon]').forEach((placeholder) => {
        placeholder.replaceWith(icon(placeholder.dataset.icon, Number(placeholder.dataset.size) || 18));
    });

    try {
        document.execCommand('styleWithCSS', false, false);
        document.execCommand('enableObjectResizing', false, false);    } catch {
        //Unsupported: the basic format continues to work.
    }

    applyStatus(config.status);
    render();
    lastSnapshot = snapshot();
    updateHistoryButtons();
})();