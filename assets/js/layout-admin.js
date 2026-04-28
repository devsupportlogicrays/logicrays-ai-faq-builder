jQuery(document).ready(function($) {
    'use strict';

    // Initialize color pickers
    $('.ai-faq-color-picker').wpColorPicker({
        change: function() {
            updatePreview();
        },
        clear: function() {
            updatePreview();
        }
    });

    // Initialize range sliders
    $('input[type="range"]').on('input change', function() {
        const value = $(this).val();
        const unit = $(this).attr('id') === 'animation_speed' ? 'ms' : 'px';
        $(this).next('.range-value').text(value + unit);
        updatePreview();
    });

    // Handle select and input changes
    $('select, input[type="checkbox"], input[type="text"]:not(.ai-faq-color-picker)').on('change', function() {
        updatePreview();
    });

    // Preview button
    $('#ai-faq-preview-btn').on('click', function(e) {
        e.preventDefault();
        updatePreview(true);
    });

    // Reset button
    $('#ai-faq-reset-btn').on('click', function(e) {
        e.preventDefault();
        
        if (confirm(logrfaqLayoutAdmin.strings.resetConfirm)) {
            resetToDefaults();
        }
    });

    // Form submission
    $('#ai-faq-layout-form').on('submit', function() {
        const submitButton = $(this).find('input[type="submit"]');
        const originalText = submitButton.val();
        
        submitButton.val(logrfaqLayoutAdmin.strings.saving).prop('disabled', true);
        
        // Re-enable after a delay (WordPress will handle the redirect)
        setTimeout(function() {
            submitButton.val(originalText).prop('disabled', false);
        }, 2000);
    });

    // FAQ item interaction in preview with proper animation
    $(document).on('click', '.ai-faq-preview .ai-faq-question', function() {
        const $item = $(this).closest('.ai-faq-item');
        const $answer = $item.find('.ai-faq-answer');
        const $icon = $(this).find('.ai-faq-icon, .ai-faq-toggle-icon');
        const formData = getFormData();
        const animationSpeed = parseInt(formData.animation_speed) || 400;
        
        if ($answer.is(':visible')) {
            $answer.slideUp(animationSpeed);
            $item.removeClass('active');
            updateIconContent($icon, formData.icon_style, false);
        } else {
            $answer.slideDown(animationSpeed);
            $item.addClass('active');
            updateIconContent($icon, formData.icon_style, true);
        }
    });

    // Update preview function
    function updatePreview(showMessage = false) {
        const formData = getFormData();
        const css = generatePreviewCSS(formData);
        
        // Apply styles to preview
        updatePreviewStyles(css);
        
        // Update preview HTML structure if needed
        updatePreviewHTML(formData);
        
        if (showMessage) {
            showNotice(logrfaqLayoutAdmin.strings.preview, 'success');
        }
    }

    // Get form data as object
    function getFormData() {
        const formData = {};
        
        // Get all form inputs
        $('#ai-faq-layout-form').find('input, select, textarea').each(function() {
            const $input = $(this);
            const name = $input.attr('name');
            
            if (!name) return;
            
            // Extract the option name from the brackets
            const match = name.match(/\[([^\]]+)\]/);
            if (!match) return;
            
            const optionName = match[1];
            
            if ($input.is(':checkbox')) {
                formData[optionName] = $input.is(':checked') ? '1' : '0';
            } else {
                formData[optionName] = $input.val();
            }
        });
        
        return formData;
    }

    // Generate CSS from form data
    function generatePreviewCSS(data) {
        // Build icon background style
        const iconBgStyle = data.icon_bg_color ? `
            background-color: ${data.icon_bg_color};
            border-radius: 50%;
            padding: 6px;
            width: auto;
            height: auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        ` : '';
        
        const css = `
            .ai-faq-preview {
                background-color: ${data.bg_color || '#ffffff'};
                padding: ${data.container_padding || 20}px;
                border-radius: ${data.border_radius || 4}px;
                font-family: ${data.font_family || 'inherit'};
            }
            
            .ai-faq-preview .ai-faq-item {
                margin-bottom: ${data.item_spacing || 10}px;
                border: ${data.border_width || 1}px solid ${data.border_color || '#dee2e6'};
                border-radius: ${data.border_radius || 4}px;
                overflow: hidden;
            }
            
            .ai-faq-preview .ai-faq-question {
                background-color: ${data.question_bg || '#f8f9fa'} !important;
                color: ${data.question_color || '#333333'} !important;
                padding: ${data.question_padding || 15}px !important;
                font-size: ${data.question_font_size || 16}px !important;
                font-family: ${data.font_family || 'inherit'} !important;
                cursor: pointer !important;
                display: flex !important;
                justify-content: space-between !important;
                align-items: center !important;
                transition: background-color 0.3s ease, opacity 0.3s ease !important;
            }
            
            .ai-faq-preview .ai-faq-question:hover {
                opacity: 0.8 !important;
            }
            
            .ai-faq-preview .ai-faq-question h4,
            .ai-faq-preview .ai-faq-question-text {
                color: ${data.question_color || '#333333'} !important;
                font-size: ${data.question_font_size || 16}px !important;
                font-family: ${data.font_family || 'inherit'} !important;
                margin: 0 !important;
                font-weight: 600 !important;
                line-height: 1.4 !important;
            }
            
            .ai-faq-preview .ai-faq-answer {
                background-color: ${data.answer_bg || '#ffffff'} !important;
                color: ${data.answer_color || '#666666'} !important;
                padding: ${data.answer_padding || 15}px !important;
                font-size: ${data.answer_font_size || 14}px !important;
                font-family: ${data.font_family || 'inherit'} !important;
                border-top: 1px solid ${data.border_color || '#dee2e6'} !important;
            }
            
            .ai-faq-preview .ai-faq-answer p {
                color: ${data.answer_color || '#666666'} !important;
                font-size: ${data.answer_font_size || 14}px !important;
                font-family: ${data.font_family || 'inherit'} !important;
                line-height: 1.6 !important;
                margin: 0 !important;
            }
            
            .ai-faq-preview .ai-faq-icon,
            .ai-faq-preview .ai-faq-toggle-icon {
                color: ${data.icon_color || '#666666'} !important;
                font-weight: bold !important;
                font-size: ${data.icon_size || 16}px !important;
                line-height: 1 !important;
                transition: transform ${data.animation_speed || 300}ms cubic-bezier(0.4, 0, 0.2, 1), 
                           background-color 0.3s ease !important;
                ${iconBgStyle}
                ${data.show_icons === '0' ? 'display: none !important;' : ''}
            }
            
            // .ai-faq-preview .ai-faq-item.active .ai-faq-toggle-icon {
            //     transform: ${data.icon_style === 'plus-minus' ? 'none' : 'rotate(180deg)'} !important;
            // }
            
            .ai-faq-preview.ai-faq-icon-left .ai-faq-question {
                flex-direction: row-reverse !important;
            }
            
            .ai-faq-preview.ai-faq-icon-left .ai-faq-toggle-icon {
                margin-left: 0 !important;
                margin-right: 10px !important;
            }
            
            .ai-faq-preview.ai-faq-icon-right .ai-faq-toggle-icon {
                margin-right: 0 !important;
                margin-left: 10px !important;
            }
            
            .ai-faq-preview .ai-faq-answer {
                transition: height ${data.animation_speed || 300}ms cubic-bezier(0.4, 0, 0.2, 1), 
                           opacity ${data.animation_speed || 300}ms cubic-bezier(0.4, 0, 0.2, 1) !important;
            }
        `;
        
        return css;
    }

    // Update preview styles
    function updatePreviewStyles(css) {
        // Remove existing preview styles
        $('#ai-faq-preview-styles').remove();
        
        // Add new styles
        $('<style id="ai-faq-preview-styles">' + css + '</style>').appendTo('head');
    }

    // Update preview HTML structure based on settings
    function updatePreviewHTML(data) {
        const $container = $('.ai-faq-preview');
        
        // Update container classes
        $container.removeClass('ai-faq-first-open ai-faq-hide-icons ai-faq-icon-left ai-faq-icon-right');
        
        if (data.first_open === '1') {
            $container.addClass('ai-faq-first-open');
        }
        
        if (data.show_icons === '0') {
            $container.addClass('ai-faq-hide-icons');
        }
        
        $container.addClass('ai-faq-icon-' + (data.icon_position || 'right'));
        
        // Update icons for all items
        $('.ai-faq-preview .ai-faq-item').each(function(index) {
            const $item = $(this);
            const $icon = $item.find('.ai-faq-icon, .ai-faq-toggle-icon');
            const isActive = $item.hasClass('active');
            const isFirst = index === 0;
            
            // Handle first item auto-open
            if (isFirst && data.first_open === '1' && !isActive) {
                $item.addClass('active');
                $item.find('.ai-faq-answer').show();
            } else if (isFirst && data.first_open === '0' && isActive) {
                $item.removeClass('active');
                $item.find('.ai-faq-answer').hide();
            }
            
            // Update icon content
            if ($icon.length) {
                const finalActiveState = $item.hasClass('active');
                updateIconContent($icon, data.icon_style, finalActiveState);
            }
        });
    }

    // Update icon content based on style and state
    function updateIconContent($icon, style, isActive) {
        if (!$icon.length) return;
        
        let iconContent = '';
        switch (style) {
            case 'arrow':
                iconContent = isActive ? '↑' : '↓';
                break;
            case 'chevron':
                iconContent = isActive ? '⌃' : '⌄';
                break;
            case 'caret':
                iconContent = isActive ? '▲' : '▼';
                break;
            default: // plus-minus
                iconContent = isActive ? '−' : '+';
                break;
        }
        $icon.html(iconContent);
    }

    // Reset to defaults
    function resetToDefaults() {
        const $button = $('#ai-faq-reset-btn');
        const originalText = $button.text();
        
        $button.text(logrfaqLayoutAdmin.strings.saving).prop('disabled', true);
        
        $.ajax({
            url: logrfaqLayoutAdmin.ajaxUrl,
            type: 'POST',
            data: {
                action: 'logrfaq_reset_layout',
                nonce: logrfaqLayoutAdmin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showNotice(response.data, 'success');
                    // Reload page after a short delay
                    setTimeout(function() {
                        window.location.reload();
                    }, 1500);
                } else {
                    showNotice(response.data || logrfaqLayoutAdmin.strings.error, 'error');
                }
            },
            error: function() {
                showNotice(logrfaqLayoutAdmin.strings.error, 'error');
            },
            complete: function() {
                $button.text(originalText).prop('disabled', false);
            }
        });
    }

    // Show notice
    function showNotice(message, type = 'info') {
        const $notice = $(`
            <div class="ai-faq-notice ${type}">
                ${message}
            </div>
        `);
        
        // Remove existing notices
        $('.ai-faq-notice').remove();
        
        // Add new notice
        $('.ai-faq-form-actions').before($notice);
        
        // Auto-remove after 3 seconds
        setTimeout(function() {
            $notice.fadeOut(function() {
                $(this).remove();
            });
        }, 3000);
    }

    // Initialize preview on page load
    updatePreview();

    // Add accessibility attributes
    $('.ai-faq-preview .ai-faq-question').attr({
        'role': 'button',
        'tabindex': '0',
        'aria-expanded': 'false'
    });

    $('.ai-faq-preview .ai-faq-answer').attr({
        'role': 'region',
        'aria-hidden': 'true'
    });

    // Handle keyboard navigation
    $(document).on('keydown', '.ai-faq-preview .ai-faq-question', function(e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            $(this).click();
        }
    });

    // Update ARIA attributes when items are toggled
    $(document).on('click', '.ai-faq-preview .ai-faq-question', function() {
        const $item = $(this).closest('.ai-faq-item');
        const $answer = $item.find('.ai-faq-answer');
        
        setTimeout(function() {
            const isExpanded = $answer.is(':visible');
            $item.find('.ai-faq-question').attr('aria-expanded', isExpanded);
            $answer.attr('aria-hidden', !isExpanded);
        }, 50);
    });

    // Debounce preview updates for better performance
    let previewTimeout;
    const originalUpdatePreview = updatePreview;
    
    updatePreview = function(showMessage = false) {
        clearTimeout(previewTimeout);
        previewTimeout = setTimeout(function() {
            originalUpdatePreview(showMessage);
        }, showMessage ? 0 : 300);
    };

    // Font family change handler with proper font loading
    $('select[name*="[font_family]"]').on('change', function() {
        const selectedFont = $(this).val();
        
        // If it's a Google Font, we might need to load it
        if (selectedFont.includes('Open Sans') || 
            selectedFont.includes('Roboto') || 
            selectedFont.includes('Lato') || 
            selectedFont.includes('Poppins')) {
            
            // Check if Google Fonts are already loaded or load them
            if (!$('link[href*="fonts.googleapis.com"]').length) {
                const googleFontsLink = 'https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600&family=Roboto:wght@400;500&family=Lato:wght@400;600&family=Poppins:wght@400;600&display=swap';
                $('<link>').attr({
                    rel: 'stylesheet',
                    href: googleFontsLink
                }).appendTo('head');
            }
        }
        
        updatePreview();
    });

    // Enhanced range slider interactions
    $('input[type="range"]').each(function() {
        const $range = $(this);
        const $valueSpan = $range.next('.range-value');
        
        // Add visual feedback on hover and focus
        $range.on('mouseenter focus', function() {
            $valueSpan.addClass('highlighted');
        }).on('mouseleave blur', function() {
            $valueSpan.removeClass('highlighted');
        });
        
        // Update value display in real-time
        $range.on('input', function() {
            const value = $(this).val();
            const unit = $(this).attr('id') === 'animation_speed' ? 'ms' : 'px';
            $valueSpan.text(value + unit);
        });
    });

    // Color picker enhancements
    $('.ai-faq-color-picker').each(function() {
        const $colorInput = $(this);
        
        // Add reset to default button for each color picker
        const defaultColors = {
            'bg_color': '#ffffff',
            'question_bg': '#f8f9fa',
            'question_color': '#333333',
            'answer_bg': '#ffffff',
            'answer_color': '#666666',
            'border_color': '#dee2e6',
            'icon_color': '#666666',
            'icon_bg_color': ''
        };
        
        const fieldName = $colorInput.attr('name').match(/\[([^\]]+)\]/);
        if (fieldName && defaultColors[fieldName[1]]) {
            const $resetBtn = $('<button type="button" class="button button-small color-reset-btn" title="Reset to default">Reset</button>');
            $colorInput.closest('.wp-picker-container').after($resetBtn);
            
            $resetBtn.on('click', function(e) {
                e.preventDefault();
                const defaultColor = defaultColors[fieldName[1]];
                $colorInput.val(defaultColor).wpColorPicker('color', defaultColor);
                updatePreview();
            });
        }
    });

    // Add tooltips for better UX
    const tooltips = {
        'first_open': 'When enabled, the first FAQ item will be expanded by default when the page loads.',
        'animation_speed': 'Controls how fast the expand/collapse animation plays (lower = faster).',
        'font_family': 'Choose the font family for all FAQ text. Some fonts may require loading.',
        'icon_bg_color': 'Optional background color for icons. Leave empty for transparent background.',
        'icon_size': 'Size of the expand/collapse icons in pixels.',
        'container_padding': 'Space inside the FAQ container around all items.',
        'item_spacing': 'Space between individual FAQ items.',
        'border_radius': 'Roundness of corners (0 = square corners, higher = more rounded).'
    };

    // Add tooltips to form fields
    Object.keys(tooltips).forEach(function(fieldName) {
        const $field = $('[name*="[' + fieldName + ']"]').closest('tr').find('th');
        if ($field.length) {
            $field.attr('title', tooltips[fieldName]).addClass('has-tooltip');
        }
    });

    // Import/Export functionality (bonus feature)
    function createImportExportButtons() {
        const $importExportDiv = $('<div class="ai-faq-import-export" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #eee;"></div>');
        
        const $exportBtn = $('<button type="button" class="button">Export Settings</button>');
        const $importBtn = $('<button type="button" class="button">Import Settings</button>');
        const $importInput = $('<input type="file" accept=".json" style="display: none;">');
        
        $importExportDiv.append(
            '<h4>Import/Export Settings</h4>',
            $exportBtn,
            ' ',
            $importBtn,
            $importInput
        );
        
        $('.ai-faq-form-actions').before($importExportDiv);
        
        // Export functionality
        $exportBtn.on('click', function() {
            const formData = getFormData();
            const dataStr = JSON.stringify(formData, null, 2);
            const dataBlob = new Blob([dataStr], {type: 'application/json'});
            
            const link = document.createElement('a');
            link.href = URL.createObjectURL(dataBlob);
            link.download = 'ai-faq-layout-settings.json';
            link.click();
            
            showNotice('Settings exported successfully!', 'success');
        });
        
        // Import functionality
        $importBtn.on('click', function() {
            $importInput.click();
        });
        
        $importInput.on('change', function(e) {
            const file = e.target.files[0];
            if (!file) return;
            
            const reader = new FileReader();
            reader.onload = function(e) {
                try {
                    const importedData = JSON.parse(e.target.result);
                    
                    // Apply imported settings to form
                    Object.keys(importedData).forEach(function(key) {
                        const $field = $('[name*="[' + key + ']"]');
                        if ($field.length) {
                            if ($field.is(':checkbox')) {
                                $field.prop('checked', importedData[key] === '1' || importedData[key] === true);
                            } else {
                                $field.val(importedData[key]);
                                
                                // Update color pickers
                                if ($field.hasClass('ai-faq-color-picker')) {
                                    $field.wpColorPicker('color', importedData[key]);
                                }
                                
                                // Update range sliders
                                if ($field.is('[type="range"]')) {
                                    const unit = key === 'animation_speed' ? 'ms' : 'px';
                                    $field.next('.range-value').text(importedData[key] + unit);
                                }
                            }
                        }
                    });
                    
                    updatePreview();
                    showNotice('Settings imported successfully!', 'success');
                    
                } catch (error) {
                    showNotice('Error importing settings: Invalid file format', 'error');
                }
            };
            reader.readAsText(file);
        });
    }
    
    // Add import/export buttons
    createImportExportButtons();

    // Performance optimization: Use requestAnimationFrame for smooth animations
    function optimizeAnimations() {
        let rafId;
        
        const smoothUpdatePreview = function() {
            if (rafId) {
                cancelAnimationFrame(rafId);
            }
            
            rafId = requestAnimationFrame(function() {
                originalUpdatePreview();
            });
        };
        
        // Replace the debounced version with RAF version for smoother updates
        $('input[type="range"]').off('input.raf').on('input.raf', smoothUpdatePreview);
    }
    
    optimizeAnimations();

    // Add keyboard shortcuts
    $(document).on('keydown', function(e) {
        // Ctrl/Cmd + S to save
        if ((e.ctrlKey || e.metaKey) && e.key === 's') {
            e.preventDefault();
            $('#ai-faq-layout-form').submit();
        }
        
        // Ctrl/Cmd + P to preview
        if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
            e.preventDefault();
            updatePreview(true);
        }
    });


});

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.ai-faq-tabs').forEach(function(container) {
        var headers = container.querySelectorAll('.ai-faq-tab-header');
        var contents = container.querySelectorAll('.ai-faq-tab-content');
        
        // Ensure first tab is active on load
        if (headers.length > 0 && contents.length > 0) {
            headers[0].classList.add('active');
            headers[0].setAttribute('aria-selected', 'true');
            contents[0].classList.add('active');
            contents[0].setAttribute('aria-hidden', 'false');
        }
        
        headers.forEach(function(header) {
            header.addEventListener('click', function() {
                var tabIndex = this.getAttribute('data-tab');
                
                // Remove active class from all headers and contents
                headers.forEach(function(h) {
                    h.classList.remove('active');
                    h.setAttribute('aria-selected', 'false');
                });
                contents.forEach(function(c) {
                    c.classList.remove('active');
                    c.setAttribute('aria-hidden', 'true');
                });
                
                // Add active class to clicked header and corresponding content
                this.classList.add('active');
                this.setAttribute('aria-selected', 'true');
                var content = document.getElementById('ai-faq-tab-' + tabIndex);
                if (content) {
                    content.classList.add('active');
                    content.setAttribute('aria-hidden', 'false');
                } else {
                }
            });
            
            // Keyboard accessibility
            header.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ' ') {
                    e.preventDefault();
                    this.click();
                }
            });
        });
    });
});