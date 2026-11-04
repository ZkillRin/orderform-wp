
(() => {
    'use strict';

    const form = document.getElementById('bpf-builder-form');
    const canvas = document.getElementById('bpf-builder-canvas');
    const schemaSource = document.getElementById('bpf-schema-source');

    if (!form || !canvas || !schemaSource) {
        return;
    }

    let schema;

    try {
        schema = JSON.parse(schemaSource.value);
    } catch {
        window.alert('No se pudo cargar la estructura del formulario.');
        return;
    }

    schema.sections = Array.isArray(schema.sections) ? schema.sections : [];
    schema.settings = schema.settings || {};
    schema.settings.rich_text = schema.settings.rich_text || {};

    const allowedSizes = [
        'bpf-text-xs',
        'bpf-text-sm',
        'bpf-text-md',
        'bpf-text-lg',
        'bpf-text-xl',
        'bpf-text-2xl',
    ];

    const imageSizes = [25, 50, 75, 100];

    const allowedExtensions = [
        'jpg',
        'jpeg',
        'png',
        'webp',
        'pdf',
        'doc',
        'docx',
    ];

    const savedRanges = new Map();

    let selectedImage = null;
    let imageToolbar = null;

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

    const getImageSizeClass = (image) => {
        return Array.from(image.classList).find((className) =>
            /^bpf-image-(25|50|75|100)$/.test(className)
        ) || 'bpf-image-50';
    };

    const setImageSize = (image, percentage) => {
        if (!image || !imageSizes.includes(percentage)) {
            return;
        }

        image.classList.remove(
            'bpf-image-25',
            'bpf-image-50',
            'bpf-image-75',
            'bpf-image-100'
        );

        image.classList.add(`bpf-image-${percentage}`);
        image.removeAttribute('width');
        image.removeAttribute('height');
    };

    const cleanRichText = (content) => {
        const parser = new DOMParser();
        const parsed = parser.parseFromString(
            String(content || ''),
            'text/html'
        );

        const allowedTags = [
            'STRONG',
            'B',
            'EM',
            'I',
            'U',
            'BR',
            'P',
            'SPAN',
            'A',
            'UL',
            'OL',
            'LI',
            'IMG',
        ];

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

                const sizeClass = getImageSizeClass(node);
                element.classList.add(sizeClass);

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
        return editor.innerText.replace(/\s+/g, ' ').trim();
    };

    const makeElement = (tag, className, text) => {
        const element = document.createElement(tag);

        if (className) {
            element.className = className;
        }

        if (text !== undefined) {
            element.textContent = text;
        }

        return element;
    };

    const makeButton = (text, action, className = 'button') => {
        const button = makeElement('button', className, text);

        button.type = 'button';
        button.dataset.builderAction = action;

        return button;
    };

    const findEditor = (key) => {
        return Array.from(
            document.querySelectorAll('[data-rich-editor]')
        ).find((editor) => editor.dataset.richEditor === key) || null;
    };

    const saveEditorRange = (editor) => {
        const selection = window.getSelection();

        if (
            selection &&
            selection.rangeCount &&
            editor.contains(selection.getRangeAt(0).commonAncestorContainer)
        ) {
            savedRanges.set(
                editor.dataset.richEditor,
                selection.getRangeAt(0).cloneRange()
            );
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

        const range = savedRanges.get(editor.dataset.richEditor);
        const selection = window.getSelection();

        editor.focus();

        if (
            range &&
            editor.contains(range.commonAncestorContainer) &&
            selection
        ) {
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

        savedRanges.set(
            editor.dataset.richEditor,
            newRange.cloneRange()
        );

        selectImage(image);
    };

    const openMediaLibrary = (editor, imageToReplace = null) => {
        if (!window.wp || !window.wp.media) {
            window.alert(
                'No se pudo cargar la biblioteca de medios de WordPress.'
            );
            return;
        }

        if (!imageToReplace) {
            saveEditorRange(editor);
        }

        const mediaFrame = window.wp.media({
            title: imageToReplace ? 'Reemplazar imagen' : 'Seleccionar imagen',
            button: {
                text: imageToReplace ? 'Reemplazar imagen' : 'Insertar imagen',
            },
            library: {
                type: 'image',
            },
            multiple: false,
        });

        mediaFrame.on('select', () => {
            const attachment = mediaFrame
                .state()
                .get('selection')
                .first()
                .toJSON();

            if (!attachment.url) {
                return;
            }

            if (imageToReplace && imageToReplace.isConnected) {
                imageToReplace.src = attachment.url;
                imageToReplace.alt = attachment.alt || attachment.title || '';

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

        imageToolbar = makeElement('div', 'bpf-image-toolbar');
        imageToolbar.setAttribute('role', 'toolbar');
        imageToolbar.setAttribute('aria-label', 'Opciones de imagen');

        const sizes = [
            ['25', '25%'],
            ['50', '50%'],
            ['75', '75%'],
            ['100', '100%'],
        ];

        const sizeGroup = makeElement('div', 'bpf-image-toolbar-sizes');

        sizes.forEach(([value, label]) => {
            const button = makeButton(
                label,
                'image-resize',
                'button bpf-image-size-button'
            );

            button.dataset.imageSize = value;
            sizeGroup.appendChild(button);
        });

        const replaceButton = makeButton(
            'Reemplazar',
            'image-replace',
            'button bpf-image-toolbar-action'
        );

        const deleteButton = makeButton(
            'Eliminar',
            'image-delete',
            'button bpf-image-toolbar-action bpf-image-delete'
        );

        imageToolbar.append(sizeGroup, replaceButton, deleteButton);
        document.body.appendChild(imageToolbar);

        return imageToolbar;
    };

    const positionImageToolbar = () => {
        if (!selectedImage || !imageToolbar || !selectedImage.isConnected) {
            hideImageToolbar();
            return;
        }

        const rect = selectedImage.getBoundingClientRect();

        imageToolbar.style.display = 'flex';
        imageToolbar.style.visibility = 'hidden';

        const toolbarRect = imageToolbar.getBoundingClientRect();

        let left = rect.left + (rect.width / 2) - (toolbarRect.width / 2);
        let top = rect.top - toolbarRect.height - 10;

        left = Math.max(
            10,
            Math.min(left, window.innerWidth - toolbarRect.width - 10)
        );

        if (top < 10) {
            top = rect.bottom + 10;
        }

        imageToolbar.style.left = `${left}px`;
        imageToolbar.style.top = `${top}px`;
        imageToolbar.style.visibility = 'visible';
    };

    const selectImage = (image) => {
        if (!image || !image.classList.contains('bpf-content-image')) {
            return;
        }

        selectedImage = image;

        const toolbar = createImageToolbar();
        const currentSize = Number(
            getImageSizeClass(image).replace('bpf-image-', '')
        );

        toolbar.querySelectorAll('[data-image-size]').forEach((button) => {
            button.classList.toggle(
                'is-active',
                currentSize === Number(button.dataset.imageSize)
            );
        });

        positionImageToolbar();
    };

    const hideImageToolbar = () => {
        if (imageToolbar) {
            imageToolbar.style.display = 'none';
        }

        selectedImage = null;
    };

    const resizeSelectedImage = (percentage) => {
        if (!selectedImage || !imageSizes.includes(percentage)) {
            return;
        }

        setImageSize(selectedImage, percentage);

        if (imageToolbar) {
            imageToolbar.querySelectorAll('[data-image-size]').forEach((button) => {
                button.classList.toggle(
                    'is-active',
                    Number(button.dataset.imageSize) === percentage
                );
            });
        }

        positionImageToolbar();
    };

    const addRichEditor = (
        parent,
        key,
        content,
        placeholder,
        className = ''
    ) => {
        const wrapper = makeElement('div', 'bpf-rich-field');

        const toolbar = makeElement('div', 'bpf-rich-toolbar');
        toolbar.dataset.editorTarget = key;

        if (
            key === 'description' ||
            key.startsWith('question-description-')
        ) {
            const imageButton = makeElement('button', '', '');

            imageButton.type = 'button';
            imageButton.dataset.richImage = '';
            imageButton.setAttribute('aria-label', 'Insertar imagen');
            imageButton.title = 'Insertar imagen';

            imageButton.appendChild(
                makeElement('span', 'dashicons dashicons-format-image')
            );

            toolbar.appendChild(imageButton);
        }

        const commands = [
            ['bold', 'B', 'Negrita'],
            ['italic', 'I', 'Cursiva'],
            ['underline', 'U', 'Subrayado'],
        ];

        commands.forEach(([command, label, description]) => {
            const button = makeElement('button', '', label);

            button.type = 'button';
            button.dataset.richCommand = command;
            button.setAttribute('aria-label', description);
            button.title = description;

            toolbar.appendChild(button);
        });

        const sizeSelect = document.createElement('select');
        sizeSelect.dataset.richSize = '';
        sizeSelect.setAttribute('aria-label', 'Tamaño del texto');

        const defaultOption = makeElement('option', '', 'Tamaño');
        defaultOption.value = '';
        sizeSelect.appendChild(defaultOption);

        [
            ['bpf-text-xs', '12 px'],
            ['bpf-text-sm', '14 px'],
            ['bpf-text-md', '16 px'],
            ['bpf-text-lg', '18 px'],
            ['bpf-text-xl', '24 px'],
            ['bpf-text-2xl', '32 px'],
        ].forEach(([value, label]) => {
            const option = makeElement('option', '', label);
            option.value = value;
            sizeSelect.appendChild(option);
        });

        toolbar.appendChild(sizeSelect);

        const editor = makeElement(
            'div',
            `bpf-rich-editor ${className}`.trim()
        );

        editor.contentEditable = 'true';
        editor.dataset.richEditor = key;
        editor.dataset.placeholder = placeholder;
        editor.setAttribute('role', 'textbox');
        editor.setAttribute('aria-multiline', 'true');
        editor.innerHTML = cleanRichText(content);

        wrapper.append(toolbar, editor);
        parent.appendChild(wrapper);

        return editor;
    };

    const makeSection = () => ({
        id: createId('section'),
        title: '',
        title_html: '',
        description: '',
        description_html: '',
        questions: [],
    });

    const existingQuestions = schema.sections.flatMap((section) =>
        Array.isArray(section.questions) ? section.questions : []
    );

    const internalSectionId = schema.sections[0]?.id || createId('section');

    schema.sections = existingQuestions.length
        ? [{
            id: internalSectionId,
            title: '',
            title_html: '',
            description: '',
            description_html: '',
            questions: existingQuestions,
        }]
        : [];

    const makeQuestion = (type) => {
        const labels = {
            short_text: 'Pregunta de texto corto',
            paragraph: 'Pregunta de párrafo',
            multiple_choice: 'Pregunta de opción múltiple',
            checkboxes: 'Pregunta de casillas de verificación',
            dropdown: 'Pregunta de lista desplegable',
            file_upload: 'Pregunta para adjuntar un archivo',
        };

        const question = {
            id: createId('question'),
            type,
            label: labels[type] || 'Pregunta sin título',
            label_html: '',
            description: '',
            description_html: '',
            required: false,
            settings: {},
        };

        if (type === 'short_text') {
            question.settings = {
                placeholder: '',
                max_length: 255,
            };
        }

        if (type === 'paragraph') {
            question.settings = {
                placeholder: '',
                max_length: 5000,
            };
        }

        if (['multiple_choice', 'checkboxes', 'dropdown'].includes(type)) {
            question.settings = {
                options: [
                    { id: createId('option'), label: 'Opción 1', label_html: '' },
                    { id: createId('option'), label: 'Opción 2', label_html: '' },
                ],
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

    const createInput = (type, value, setting, placeholder = '') => {
        const input = document.createElement('input');

        input.type = type;
        input.value = value ?? '';
        input.placeholder = placeholder;
        input.dataset.questionSetting = setting;

        return input;
    };

    const createSection = (section) => {
        const container = makeElement('div', 'bpf-question-list');

        container.dataset.sectionId = section.id;

        section.questions.forEach((question, index) => {
            container.appendChild(createQuestion(question, index));
        });

        return container;
    };

    const createQuestion = (question, questionIndex) => {
        const card = makeElement('article', 'bpf-question-card');
        card.dataset.questionId = question.id;

        const questionTypes = {
            short_text: 'Texto corto',
            paragraph: 'Párrafo',
            multiple_choice: 'Opción múltiple',
            checkboxes: 'Casillas de verificación',
            dropdown: 'Lista desplegable',
            file_upload: 'Subir archivo',
        };

        const header = makeElement('div', 'bpf-question-header');
        const headerInfo = makeElement('div', 'bpf-question-header-info');

        headerInfo.append(
            makeElement('span', 'bpf-question-number', `Pregunta ${questionIndex + 1}`),
            makeElement(
                'span',
                'bpf-question-type-label',
                questionTypes[question.type] || 'Pregunta'
            )
        );

        const actions = makeElement('div', 'bpf-item-actions');

        actions.append(
            makeButton('↑', 'question-up', 'button bpf-icon-button'),
            makeButton('↓', 'question-down', 'button bpf-icon-button'),
            makeButton('Eliminar', 'question-delete', 'button-link submitdelete')
        );

        header.append(headerInfo, actions);
        card.appendChild(header);

        const content = makeElement('div', 'bpf-question-content');

        addRichEditor(
            content,
            `question-label-${question.id}`,
            question.label_html || escapeHtml(question.label),
            'Escribe tu pregunta',
            'bpf-question-label'
        );

        addRichEditor(
            content,
            `question-description-${question.id}`,
            question.description_html || escapeHtml(question.description),
            'Agrega una descripción o indicación (opcional)',
            'bpf-question-description'
        );

        card.appendChild(content);

        const settingsPanel = makeElement('div', 'bpf-question-configuration');
        const settingsHeading = makeElement('div', 'bpf-configuration-heading');

        settingsHeading.append(
            makeElement('strong', '', 'Configuración de respuesta')
        );

        const requiredLabel = makeElement('label', 'bpf-required-setting');
        const requiredCheckbox = document.createElement('input');

        requiredCheckbox.type = 'checkbox';
        requiredCheckbox.checked = Boolean(question.required);
        requiredCheckbox.dataset.questionSetting = 'required';

        requiredLabel.append(
            requiredCheckbox,
            document.createTextNode('Respuesta obligatoria')
        );

        settingsHeading.appendChild(requiredLabel);
        settingsPanel.appendChild(settingsHeading);

        const settings = question.settings || {};

        if (question.type === 'short_text' || question.type === 'paragraph') {
            const fields = makeElement('div', 'bpf-question-settings');

            const placeholderGroup = makeElement('label', 'bpf-setting-field');
            placeholderGroup.appendChild(
                makeElement('span', '', 'Texto de ayuda')
            );

            placeholderGroup.appendChild(
                createInput(
                    'text',
                    settings.placeholder,
                    'placeholder',
                    'Ej. Escribe tu respuesta'
                )
            );

            const lengthGroup = makeElement('label', 'bpf-setting-field');
            lengthGroup.appendChild(
                makeElement('span', '', 'Longitud máxima')
            );

            const lengthInput = createInput(
                'number',
                settings.max_length || (question.type === 'paragraph' ? 5000 : 255),
                'max_length'
            );

            lengthInput.min = '1';
            lengthInput.max = question.type === 'paragraph' ? '10000' : '5000';

            lengthGroup.appendChild(lengthInput);

            fields.append(placeholderGroup, lengthGroup);
            settingsPanel.appendChild(fields);
        }

        if (['multiple_choice', 'checkboxes', 'dropdown'].includes(question.type)) {
            const optionsPanel = makeElement('div', 'bpf-options-panel');

            const options = Array.isArray(settings.options)
                ? settings.options
                : [];

            optionsPanel.appendChild(
                makeElement('strong', 'bpf-options-heading', 'Opciones de respuesta')
            );

            const optionsContainer = makeElement('div', 'bpf-question-options');

            options.forEach((option, index) => {
                const optionRow = makeElement('div', 'bpf-option-row');
                optionRow.dataset.optionId = option.id;

                optionRow.appendChild(
                    makeElement('span', 'bpf-option-number', `${index + 1}.`)
                );

                addRichEditor(
                    optionRow,
                    `option-${question.id}-${option.id}`,
                    option.label_html || escapeHtml(option.label),
                    'Escribe una opción',
                    'bpf-option-label'
                );

                optionRow.appendChild(
                    makeButton('×', 'option-delete', 'button bpf-icon-button')
                );

                optionsContainer.appendChild(optionRow);
            });

            optionsPanel.appendChild(optionsContainer);

            optionsPanel.appendChild(
                makeButton('+ Agregar opción', 'option-add', 'button bpf-add-option')
            );

            settingsPanel.appendChild(optionsPanel);
        }

        if (question.type === 'file_upload') {
            const fileSettings = makeElement('div', 'bpf-file-settings');

            fileSettings.appendChild(
                makeElement('strong', '', 'Archivos permitidos')
            );

            const extensionContainer = makeElement('div', 'bpf-file-extensions');

            allowedExtensions.forEach((extension) => {
                const label = makeElement('label', 'bpf-file-extension');
                const checkbox = document.createElement('input');

                checkbox.type = 'checkbox';
                checkbox.value = extension;
                checkbox.dataset.fileExtension = extension;

                checkbox.checked = Array.isArray(settings.allowed_extensions)
                    ? settings.allowed_extensions.includes(extension)
                    : true;

                label.append(
                    checkbox,
                    document.createTextNode(extension.toUpperCase())
                );

                extensionContainer.appendChild(label);
            });

            fileSettings.appendChild(extensionContainer);

            fileSettings.appendChild(
                makeElement(
                    'p',
                    'bpf-file-limit',
                    'Se permite un archivo por pregunta. Tamaño máximo: 10 MB.'
                )
            );

            settingsPanel.appendChild(fileSettings);
        }

        card.appendChild(settingsPanel);

        return card;
    };

    const syncDOMToSchema = () => {
        const titleEditor = findEditor('title');
        const descriptionEditor = findEditor('description');

        if (titleEditor) {
            schema.settings.rich_text.title = cleanRichText(titleEditor.innerHTML);
        }

        if (descriptionEditor) {
            schema.settings.rich_text.description = cleanRichText(
                descriptionEditor.innerHTML
            );
        }

        const container = canvas.querySelector('.bpf-question-list');

        if (!container) {
            schema.sections = [];
            return;
        }

        const sectionId = container.dataset.sectionId;

        const existingSection = schema.sections.find(
            (section) => section.id === sectionId
        );

        const questions = Array.from(
            container.querySelectorAll('.bpf-question-card')
        ).map((questionElement) => {
            const questionId = questionElement.dataset.questionId;

            const previousQuestion = existingSection?.questions.find(
                (question) => question.id === questionId
            );

            if (!previousQuestion) {
                return null;
            }

            const labelEditor = findEditor(`question-label-${questionId}`);
            const descriptionEditor = findEditor(
                `question-description-${questionId}`
            );

            const requiredInput = questionElement.querySelector(
                '[data-question-setting="required"]'
            );

            const question = {
                ...previousQuestion,
                label: labelEditor ? getPlainText(labelEditor) : previousQuestion.label,
                label_html: labelEditor
                    ? cleanRichText(labelEditor.innerHTML)
                    : '',
                description: descriptionEditor
                    ? getPlainText(descriptionEditor)
                    : '',
                description_html: descriptionEditor
                    ? cleanRichText(descriptionEditor.innerHTML)
                    : '',
                required: requiredInput ? requiredInput.checked : false,
                settings: { ...previousQuestion.settings },
            };

            if (['short_text', 'paragraph'].includes(question.type)) {
                const placeholder = questionElement.querySelector(
                    '[data-question-setting="placeholder"]'
                );

                const maxLength = questionElement.querySelector(
                    '[data-question-setting="max_length"]'
                );

                question.settings.placeholder = placeholder
                    ? placeholder.value
                    : '';

                question.settings.max_length = maxLength
                    ? Number(maxLength.value)
                    : 255;
            }

            if (['multiple_choice', 'checkboxes', 'dropdown'].includes(question.type)) {
                const options = Array.from(
                    questionElement.querySelectorAll('.bpf-option-row')
                );

                question.settings.options = options.map((optionElement) => {
                    const optionId = optionElement.dataset.optionId;

                    const editor = findEditor(
                        `option-${questionId}-${optionId}`
                    );

                    return {
                        id: optionId,
                        label: editor ? getPlainText(editor) : '',
                        label_html: editor
                            ? cleanRichText(editor.innerHTML)
                            : '',
                    };
                });
            }

            if (question.type === 'file_upload') {
                question.settings.allowed_extensions = Array.from(
                    questionElement.querySelectorAll('[data-file-extension]:checked')
                ).map((input) => input.dataset.fileExtension);

                question.settings.max_files = 1;
                question.settings.max_file_size_mb = 10;
            }

            return question;
        }).filter(Boolean);

        schema.sections = questions.length
            ? [{
                id: sectionId,
                title: '',
                title_html: '',
                description: '',
                description_html: '',
                questions,
            }]
            : [];
    };

    const renderCanvas = () => {
        canvas.replaceChildren();

        const questionCount = schema.sections.reduce(
            (total, section) => total + section.questions.length,
            0
        );

        if (questionCount === 0) {
            const empty = makeElement('div', 'bpf-builder-empty');

            empty.append(
                makeElement('h2', '', 'Comienza a crear tu formulario'),
                makeElement('p', '', 'Agrega tu primera pregunta desde el panel de herramientas.'),
                makeButton('Agregar primera pregunta', 'add-first-question', 'button button-primary')
            );

            canvas.appendChild(empty);
        } else {
            schema.sections.forEach((section) => {
                canvas.appendChild(createSection(section));
            });
        }

        const questionCountElement = document.getElementById('bpf-question-count');

        if (questionCountElement) {
            questionCountElement.textContent = String(questionCount);
        }
    };

    const addQuestion = (type) => {
        syncDOMToSchema();

        if (!schema.sections.length) {
            schema.sections.push(makeSection());
        }

        schema.sections[0].questions.push(makeQuestion(type));

        renderCanvas();
    };

    const moveItem = (items, index, direction) => {
        const newIndex = index + direction;

        if (newIndex < 0 || newIndex >= items.length) {
            return;
        }

        [items[index], items[newIndex]] = [items[newIndex], items[index]];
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

    const previewForm = () => {
        syncDOMToSchema();

        const titleEditor = findEditor('title');
        const descriptionEditor = findEditor('description');

        const titleHtml = titleEditor
            ? cleanRichText(titleEditor.innerHTML)
            : '';

        const descriptionHtml = descriptionEditor
            ? cleanRichText(descriptionEditor.innerHTML)
            : '';

        const titleText = titleEditor
            ? getPlainText(titleEditor)
            : 'Vista previa del formulario';

        const preview = window.open('', '_blank');

        if (!preview) {
            window.alert('Permite las ventanas emergentes para visualizar el formulario.');
            return;
        }

        const questionHtml = schema.sections.flatMap(
            (section) => section.questions
        ).map((question) => {
            const labelHtml = question.label_html
                ? cleanRichText(question.label_html)
                : escapeHtml(getDisplayQuestionLabel(question));

            const description = question.description_html
                ? cleanRichText(question.description_html)
                : escapeHtml(question.description || '');

            const required = question.required ? 'required' : '';

            const requiredMark = question.required
                ? '<span class="bpf-preview-required">*</span>'
                : '';

            const settings = question.settings || {};

            let control = '';

            if (question.type === 'short_text') {
                control = `
                    <input
                        type="text"
                        ${required}
                        maxlength="${Number(settings.max_length) || 255}"
                        placeholder="${escapeHtml(settings.placeholder || 'Escribe tu respuesta')}"
                    >
                `;
            } else if (question.type === 'paragraph') {
                control = `
                    <textarea
                        ${required}
                        maxlength="${Number(settings.max_length) || 5000}"
                        placeholder="${escapeHtml(settings.placeholder || 'Escribe tu respuesta')}"
                    ></textarea>
                `;
            } else if (question.type === 'file_upload') {
                const extensions = Array.isArray(settings.allowed_extensions)
                    ? settings.allowed_extensions.map((extension) => `.${extension}`).join(',')
                    : '.jpg,.jpeg,.png,.webp,.pdf,.doc,.docx';

                control = `
                    <input
                        type="file"
                        ${required}
                        accept="${escapeHtml(extensions)}"
                    >
                    <p class="bpf-preview-help">Un archivo · Tamaño máximo: 10 MB</p>
                `;
            } else if (question.type === 'dropdown') {
                const options = (settings.options || []).map((option) => {
                    const label = option.label_html
                        ? cleanRichText(option.label_html)
                        : escapeHtml(getDisplayOptionLabel(option));

                    return `<option value="${escapeHtml(option.id)}">${label}</option>`;
                }).join('');

                control = `
                    <select ${required}>
                        <option value="">Selecciona una opción</option>
                        ${options}
                    </select>
                `;
            } else if (
                question.type === 'multiple_choice' ||
                question.type === 'checkboxes'
            ) {
                const inputType = question.type === 'multiple_choice'
                    ? 'radio'
                    : 'checkbox';

                const options = (settings.options || []).map((option) => {
                    const label = option.label_html
                        ? cleanRichText(option.label_html)
                        : escapeHtml(getDisplayOptionLabel(option));

                    return `
                        <label class="bpf-preview-option">
                            <input
                                type="${inputType}"
                                name="question_${escapeHtml(question.id)}"
                                value="${escapeHtml(option.id)}"
                                ${required && inputType === 'radio' ? 'required' : ''}
                            >
                            <span>${label}</span>
                        </label>
                    `;
                }).join('');

                control = `<div class="bpf-preview-options">${options}</div>`;
            }

            return `
                <article class="bpf-preview-question">
                    <div class="bpf-preview-question-heading">
                        <span>${labelHtml}</span>
                        ${requiredMark}
                    </div>

                    ${description ? `<div class="bpf-preview-description">${description}</div>` : ''}

                    <div class="bpf-preview-control">
                        ${control}
                    </div>
                </article>
            `;
        }).join('');

        const savedSubmitLabel = schema.settings?.submit_label || '';

        const submitLabel = escapeHtml(
            !savedSubmitLabel || savedSubmitLabel === 'Submit response'
                ? 'Enviar respuesta'
                : savedSubmitLabel
        );

        const previewCssUrl = window.BPFBuilder?.previewCssUrl || '';

        preview.document.write(`
            <!DOCTYPE html>
            <html lang="es">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1">
                <title>${escapeHtml(titleText)}</title>
                <link rel="stylesheet" href="${escapeHtml(previewCssUrl)}">
            </head>

            <body class="bpf-preview-page">
                <main class="bpf-preview-container">
                    <header class="bpf-preview-header">
                        <h1>${titleHtml || escapeHtml(titleText)}</h1>

                        <div class="bpf-preview-header-description">
                            ${descriptionHtml}
                        </div>
                    </header>

                    ${questionHtml}

                    <button type="button" class="bpf-preview-submit">
                        ${submitLabel}
                    </button>
                </main>
            </body>
            </html>
        `);

        preview.document.close();
    };

    document.addEventListener('focusin', (event) => {
        const editor = event.target.closest('[data-rich-editor]');

        if (editor) {
            editor.dataset.active = 'true';
            saveEditorRange(editor);
        }
    });

    document.addEventListener('mouseup', (event) => {
        const editor = event.target.closest('[data-rich-editor]');

        if (editor) {
            saveEditorRange(editor);
        }
    });

    document.addEventListener('keyup', (event) => {
        const editor = event.target.closest('[data-rich-editor]');

        if (editor) {
            saveEditorRange(editor);
        }
    });

    document.addEventListener('mousedown', (event) => {
        if (
            event.target.closest('[data-rich-command]') ||
            event.target.closest('[data-rich-image]')
        ) {
            event.preventDefault();
        }
    });

    document.addEventListener('pointerdown', (event) => {
        const sizeSelect = event.target.closest('[data-rich-size]');

        if (!sizeSelect) {
            return;
        }

        const toolbar = sizeSelect.closest('[data-editor-target]');
        const editor = toolbar ? findEditor(toolbar.dataset.editorTarget) : null;

        if (editor) {
            saveEditorRange(editor);
        }
    });

    document.addEventListener('change', (event) => {
        const sizeSelect = event.target.closest('[data-rich-size]');

        if (!sizeSelect || !sizeSelect.value) {
            return;
        }

        const toolbar = sizeSelect.closest('[data-editor-target]');
        const editor = toolbar ? findEditor(toolbar.dataset.editorTarget) : null;
        const className = sizeSelect.value;

        sizeSelect.value = '';

        if (!editor || !allowedSizes.includes(className)) {
            return;
        }

        const range = savedRanges.get(editor.dataset.richEditor);

        if (!range || range.collapsed || !editor.contains(range.commonAncestorContainer)) {
            return;
        }

        editor.focus();

        const selection = window.getSelection();

        if (!selection) {
            return;
        }

        selection.removeAllRanges();
        selection.addRange(range);

        const activeRange = selection.getRangeAt(0);
        const fragment = activeRange.extractContents();
        const span = document.createElement('span');

        span.className = className;
        span.appendChild(fragment);
        activeRange.insertNode(span);

        const newRange = document.createRange();
        newRange.selectNodeContents(span);

        selection.removeAllRanges();
        selection.addRange(newRange);

        savedRanges.set(
            editor.dataset.richEditor,
            newRange.cloneRange()
        );
    });

    document.addEventListener('click', (event) => {
        const toolbarAction = event.target.closest('[data-builder-action]');

        if (toolbarAction && toolbarAction.closest('.bpf-image-toolbar')) {
            const action = toolbarAction.dataset.builderAction;

            if (action === 'image-resize') {
                resizeSelectedImage(
                    Number(toolbarAction.dataset.imageSize)
                );
            }

            if (action === 'image-replace' && selectedImage) {
                const imageToReplace = selectedImage;
                const editor = imageToReplace.closest('[data-rich-editor]');

                if (editor) {
                    openMediaLibrary(editor, imageToReplace);
                }
            }

            if (action === 'image-delete' && selectedImage) {
                selectedImage.remove();
                hideImageToolbar();
            }

            return;
        }

        const imageButton = event.target.closest('[data-rich-image]');

        if (imageButton) {
            const toolbar = imageButton.closest('[data-editor-target]');
            const editor = toolbar ? findEditor(toolbar.dataset.editorTarget) : null;

            if (editor) {
                openMediaLibrary(editor);
            }

            return;
        }

        const commandButton = event.target.closest('[data-rich-command]');

        if (commandButton) {
            const toolbar = commandButton.closest('[data-editor-target]');
            const editor = toolbar ? findEditor(toolbar.dataset.editorTarget) : null;

            if (!editor) {
                return;
            }

            editor.focus();

            const range = savedRanges.get(editor.dataset.richEditor);

            if (range && editor.contains(range.commonAncestorContainer)) {
                const selection = window.getSelection();
                selection.removeAllRanges();
                selection.addRange(range);
            }

            document.execCommand(commandButton.dataset.richCommand, false, null);
            saveEditorRange(editor);

            return;
        }

        const actionButton = event.target.closest('[data-builder-action]');

        if (!actionButton) {
            return;
        }

        const action = actionButton.dataset.builderAction;

        if (action === 'add-first-question') {
            addQuestion('short_text');
            return;
        }

        const questionElement = actionButton.closest('.bpf-question-card');

        if (!questionElement) {
            return;
        }

        const questionList = questionElement.closest('.bpf-question-list');

        if (!questionList) {
            return;
        }

        syncDOMToSchema();

        const section = schema.sections.find(
            (item) => item.id === questionList.dataset.sectionId
        );

        if (!section) {
            return;
        }

        const questionId = questionElement.dataset.questionId;

        const index = section.questions.findIndex(
            (question) => question.id === questionId
        );

        if (index < 0) {
            return;
        }

        const question = section.questions[index];

        if (action === 'question-delete') {
            section.questions.splice(index, 1);
        }

        if (action === 'question-up') {
            moveItem(section.questions, index, -1);
        }

        if (action === 'question-down') {
            moveItem(section.questions, index, 1);
        }

        if (action === 'option-add') {
            if (!Array.isArray(question.settings.options)) {
                question.settings.options = [];
            }

            question.settings.options.push({
                id: createId('option'),
                label: `Opción ${question.settings.options.length + 1}`,
                label_html: '',
            });
        }

        if (action === 'option-delete') {
            const optionElement = actionButton.closest('.bpf-option-row');
            const optionId = optionElement.dataset.optionId;

            question.settings.options = question.settings.options.filter(
                (option) => option.id !== optionId
            );
        }

        renderCanvas();
    });

    document.querySelectorAll('[data-question-type]').forEach((button) => {
        button.addEventListener('click', () => {
            addQuestion(button.dataset.questionType);
        });
    });

    document.querySelectorAll('.bpf-add-first-question').forEach((button) => {
        button.addEventListener('click', () => addQuestion('short_text'));
    });

    const previewButton = document.getElementById('bpf-preview-button');

    if (previewButton) {
        previewButton.addEventListener('click', previewForm);
    }

    form.addEventListener('submit', (event) => {
        try {
            syncDOMToSchema();

            const titleEditor = findEditor('title');
            const descriptionEditor = findEditor('description');

            const titleValue = document.getElementById('bpf-form-title-value');
            const descriptionValue = document.getElementById('bpf-form-description-value');

            const title = titleEditor ? getPlainText(titleEditor) : '';

            if (!title) {
                event.preventDefault();
                window.alert('Escribe un título para el formulario antes de guardarlo.');

                if (titleEditor) {
                    titleEditor.focus();
                }

                return;
            }

            titleValue.value = title;
            descriptionValue.value = descriptionEditor
                ? getPlainText(descriptionEditor)
                : '';

            schemaSource.value = JSON.stringify(schema);
        } catch {
            event.preventDefault();
            window.alert('No se pudo preparar la estructura del formulario. Revisa el contenido e inténtalo de nuevo.');
        }
    });

    document.addEventListener('click', (event) => {
        const image = event.target.closest(
            '[data-rich-editor] img.bpf-content-image'
        );

        if (image) {
            event.preventDefault();
            selectImage(image);
            return;
        }

        if (event.target.closest('.bpf-image-toolbar')) {
            return;
        }

        hideImageToolbar();
    });

    window.addEventListener('resize', positionImageToolbar);
    window.addEventListener('scroll', positionImageToolbar, true);

    renderCanvas();
})();
