/**
 * FAQ Groups Admin JavaScript
 * Handles FAQ group administration interface
 */

jQuery(document).ready(function($) {
    
    'use strict';
    
    // Initialize FAQ Groups functionality
    var FAQGroupsAdmin = {
        
        // Configuration
        config: {
            faqIndex: $('#faq-questions-list .faq-question-row').length,
            modal: $('#ai-faq-group-modal'),
            templates: {
                faqRow: $('#faq-questions-template').html()
            }
        },
        
        // Initialize all functionality
        init: function() {
            this.bindEvents();
            this.initSortable();
            this.initializeExistingFAQs();
        },
        
        // Bind all event handlers
        bindEvents: function() {
            var self = this;
            
            // Add new FAQ question manually
            $('#group-add-faq-question-btn').on('click', function(e) {
                e.preventDefault();
                self.addNewFAQRow();
            });
            
            // Remove FAQ question
            $(document).on('click', '.faq-remove-btn', function(e) {
                e.preventDefault();
                self.removeFAQRow($(this));
            });

            // Toggle FAQ question content
            $(document).on('click', '.faq-toggle-btn', function(e) {
                e.preventDefault();
                self.toggleFAQContent($(this));
            });
            
            // AI Generation Modal Events
            $('#generate-group-faqs-btn').on('click', function(e) {
                e.preventDefault();
                self.openAIModal();
            });
            
            // Modal close events
            $('.ai-faq-modal-close, #ai-faq-group-cancel-btn').on('click', function(e) {
                e.preventDefault();
                self.closeAIModal();
            });
            
            // Close modal on outside click
            $(window).on('click', function(event) {
                if (event.target === self.config.modal[0]) {
                    self.closeAIModal();
                }
            });
            
            // Generate FAQs with AI
            $('#ai-faq-group-generate-btn').on('click', function(e) {
                e.preventDefault();
                self.generateFAQsWithAI($(this));
            });
            
            // Auto-expand content for better UX
            $(document).on('focus', '.faq-field input, .faq-field textarea', function() {
                var content = $(this).closest('.faq-question-content');
                if (!content.is(':visible')) {
                    var toggleBtn = $(this).closest('.faq-question-row').find('.faq-toggle-btn');
                    self.toggleFAQContent(toggleBtn);
                }
            });
            
            // Handle keyboard shortcuts
            $(document).on('keydown', function(e) {
                // Ctrl/Cmd + Enter to save
                if ((e.ctrlKey || e.metaKey) && e.keyCode === 13) {
                    $('#publish, #save-post').click();
                }
                
                // Escape to close modal
                if (e.keyCode === 27) {
                    self.closeAIModal();
                }
            });
        },
        
        // Initialize sortable functionality
        initSortable: function() {
            var self = this;
            
            $('#faq-questions-list').sortable({
                handle: '.faq-question-header',
                placeholder: 'faq-placeholder',
                tolerance: 'pointer',
                start: function(e, ui) {
                    ui.placeholder.height(ui.item.height());
                },
                stop: function(e, ui) {
                    self.updateFAQNumbers();
                    self.showSuccessMessage('FAQ order updated');
                }
            });
        },
        
        // Initialize existing FAQs on page load
        initializeExistingFAQs: function() {
            var self = this;
            
            // Collapse all FAQ content by default except first
            $('.faq-question-row:not(:first) .faq-question-content').hide();
            $('.faq-question-row:not(:first) .faq-toggle-btn .dashicons')
                .removeClass('dashicons-arrow-down-alt2')
                .addClass('dashicons-arrow-up-alt2');
            
            // Wait for WordPress editor to be fully loaded
            var initAttempts = 0;
            var maxInitAttempts = 20;
            
            function waitForEditorAndInit() {
                initAttempts++;
                
                // Check if WordPress editor is available
                if (typeof wp !== 'undefined' && wp.editor && typeof wp.editor.initialize === 'function') {
                    console.log('WordPress editor ready, initializing FAQ editors...');
                    
                    // Initialize editors for all existing FAQ rows (exclude template)
                    $('#faq-questions-list .faq-question-row').each(function(index) {
                        var $row = $(this);
                        var $textarea = $row.find('textarea[name*="[answer]"]');
                        if (!$textarea.length) { return; }
                        
                        var id = $textarea.attr('id');
                        // Skip if this is a template row with placeholder
                        if (id && id.indexOf('{{INDEX}}') !== -1) { return; }
                        
                        // Ensure textarea has proper ID
                        if (!id) {
                            id = 'faq_answer_' + index;
                            $textarea.attr('id', id);
                        }
                        
                        // Initialize editor if not already done
                        if (typeof tinyMCE === 'undefined' || !tinyMCE.get(id)) {
                            setTimeout(function() { 
                                self.initializeEditorForRow($row, index); 
                            }, 100 + (index * 50)); // Stagger initialization with longer delays
                        }
                    });
                    
                    self.updateFAQNumbers();
                    return;
                }
                
                // If editor not ready and we haven't exceeded attempts, try again
                if (initAttempts < maxInitAttempts) {
                    setTimeout(waitForEditorAndInit, 100);
                } else {
                    console.log('WordPress editor not ready after', maxInitAttempts * 100, 'ms, using fallback');
                    // Fallback: initialize with basic functionality
                    self.initializeBasicFAQFunctionality();
                }
            }
            
            // Start waiting for editor
            waitForEditorAndInit();
        },
        
        // Basic FAQ functionality fallback
        initializeBasicFAQFunctionality: function() {
            console.log('Initializing basic FAQ functionality...');
            this.updateFAQNumbers();
            
            // Basic editor initialization without WordPress editor
            $('#faq-questions-list .faq-question-row').each(function(index) {
                var $row = $(this);
                var $textarea = $row.find('textarea[name*="[answer]"]');
                if (!$textarea.length) { return; }
                
                var id = $textarea.attr('id');
                if (!id) {
                    id = 'faq_answer_' + index;
                    $textarea.attr('id', id);
                }
                
                // Make textarea larger for better editing experience
                $textarea.css({
                    'height': '150px',
                    'width': '100%',
                    'resize': 'vertical'
                });
            });
        },
        
        // Add new FAQ row
        addNewFAQRow: function() {
            if (!this.config.templates.faqRow) {
                return;
            }
            
            var template = this.config.templates.faqRow;
            var newRow = template.replace(/{{INDEX}}/g, this.config.faqIndex);
            var $newRow = $(newRow);
            
            $('#faq-questions-list').append($newRow);
            
            // Focus on the question field
            $newRow.find('input[type="text"]').focus();
            
            // Ensure the new row is expanded
            $newRow.find('.faq-question-content').show();
            $newRow.find('.faq-toggle-btn .dashicons')
                .removeClass('dashicons-arrow-up-alt2')
                .addClass('dashicons-arrow-down-alt2');
            
            // Initialize the rich text editor for the new row with proper timing
            var self = this;
            setTimeout(function() {
                self.initializeEditorForRow($newRow, self.config.faqIndex);
            }, 100);
            
            this.config.faqIndex++;
            this.updateFAQNumbers();
            this.showSuccessMessage('New FAQ added');
        },
        
        // Remove FAQ row
        removeFAQRow: function($button) {
            var self = this;
            var $row = $button.closest('.faq-question-row');
            var i18n = (window.logicraysAiFaqGroupsAdmin && window.logicraysAiFaqGroupsAdmin.i18n) ? window.logicraysAiFaqGroupsAdmin.i18n : {};
            var confirmText = i18n.confirmRemove || 'Are you sure you want to remove this FAQ?';
            
            if (confirm(confirmText)) {
                // Remove TinyMCE instance before removing row
                var $textarea = $row.find('textarea');
                var textareaId = $textarea.attr('id');
                if (textareaId && typeof tinyMCE !== 'undefined' && tinyMCE.get(textareaId)) {
                    tinyMCE.get(textareaId).remove();
                }
                
                $row.fadeOut(300, function() {
                    $(this).remove();
                    self.updateFAQNumbers();
                    self.showSuccessMessage('FAQ removed');
                });
            }
        },
        
        // Toggle FAQ content visibility
        toggleFAQContent: function($button) {
            var $content = $button.closest('.faq-question-row').find('.faq-question-content');
            var $icon = $button.find('.dashicons');
            
            $content.slideToggle(200, function() {
                if ($content.is(':visible')) {
                    $icon.removeClass('dashicons-arrow-up-alt2').addClass('dashicons-arrow-down-alt2');
                } else {
                    $icon.removeClass('dashicons-arrow-down-alt2').addClass('dashicons-arrow-up-alt2');
                }
            });
        },
        
        // Open AI generation modal
        openAIModal: function() {
            var postTitle = $('#title').val() || '';
            $('#ai-faq-group-title').val(postTitle);
            
            this.config.modal.fadeIn(300);
            $('#ai-faq-group-title').focus();
        },
        
        // Close AI generation modal
        closeAIModal: function() {
            this.config.modal.fadeOut(300);
            $('#ai-faq-group-error').hide();
            $('#ai-faq-group-loading').hide();
            $('#ai-faq-group-generate-btn').prop('disabled', false);
        },
        
        // Generate FAQs with AI
        generateFAQsWithAI: function($button) {
            var self = this;
            var title = $('#ai-faq-group-title').val().trim();
            var description = $('#ai-faq-group-description').val().trim();
            
            // Validation
            if (!title) {
                this.showError('Please enter a title.');
                $('#ai-faq-group-title').focus();
                return;
            }
            
            // Show loading state
            $('#ai-faq-group-loading').show();
            $('#ai-faq-group-error').hide();
            $button.prop('disabled', true);
            
            // AJAX request
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'logrfaq_generate_group_faqs',
                    title: title,
                    description: description,
                    nonce: logicraysAiFaqGroupsAdmin.nonce
                },
                timeout: 30000, // 30 seconds timeout
                success: function(response) {
                    self.handleAIResponse(response, $button);
                },
                error: function(xhr, status, error) {
                    self.handleAIError(error, $button);
                }
            });
        },
        
        // Handle AI generation response
        handleAIResponse: function(response, $button) {
            $('#ai-faq-group-loading').hide();
            $button.prop('disabled', false);
            
            if (response.success && response.data.faqs) {
                this.replaceFAQsWithGenerated(response.data.faqs);
                this.closeAIModal();
                this.showSuccessMessage('FAQs generated successfully! ' + response.data.faqs.length + ' questions created.');
            } else {
                var errorMessage = response.data || 'Failed to generate FAQs. Please try again.';
                this.showError(errorMessage);
            }
        },
        
        // Handle AI generation error
        handleAIError: function(error, $button) {
            $('#ai-faq-group-loading').hide();
            $button.prop('disabled', false);
            
            var errorMessage = 'An unexpected error occurred. Please try again later.';
            if (error === 'timeout') {
                errorMessage = 'Request timed out. Please try again with a shorter description.';
            }
            
            this.showError(errorMessage);
        },
        
        // Replace existing FAQs with generated ones
        replaceFAQsWithGenerated: function(faqs) {
            var self = this;
            
            // Remove all existing TinyMCE instances
            $('#faq-questions-list .faq-question-row').each(function() {
                var $textarea = $(this).find('textarea');
                var textareaId = $textarea.attr('id');
                if (textareaId && typeof tinyMCE !== 'undefined' && tinyMCE.get(textareaId)) {
                    tinyMCE.get(textareaId).remove();
                }
            });
            
            // Clear existing FAQs
            $('#faq-questions-list').empty();
            
            // Add generated FAQs
            $.each(faqs, function(index, faq) {
                var template = self.config.templates.faqRow;
                var newRow = template.replace(/{{INDEX}}/g, index).replace(/{{NUMBER}}/g, index + 1);
                var $newRow = $(newRow);
                
                // Populate with generated data
                $newRow.find('input[type="text"]').val(faq.question);
                $newRow.find('textarea').val(faq.answer);
                
                // Expand the first few FAQs for review
                if (index < 3) {
                    $newRow.find('.faq-question-content').show();
                    $newRow.find('.faq-toggle-btn .dashicons')
                        .removeClass('dashicons-arrow-up-alt2')
                        .addClass('dashicons-arrow-down-alt2');
                }
                
                $('#faq-questions-list').append($newRow);
            });
            
            // Initialize editors for all generated FAQs after they're all added to DOM
            setTimeout(function() {
                $('#faq-questions-list .faq-question-row').each(function(index) {
                    self.initializeEditorForRow($(this), index);
                });
            }, 200);
            
            this.config.faqIndex = faqs.length;
            this.updateFAQNumbers();
        },
        
        // Update FAQ numbers and form field names
        updateFAQNumbers: function() {
            $('#faq-questions-list .faq-question-row').each(function(index) {
                var $row = $(this);
                
                // Update data index
                $row.attr('data-index', index);
                
                // Update FAQ number display
                $row.find('.faq-number').text(index + 1);
                
                // Update form field names and IDs
                $row.find('input, textarea').each(function() {
                    var name = $(this).attr('name');
                    if (name) {
                        var newName = name.replace(/\[\d+\]/, '[' + index + ']');
                        $(this).attr('name', newName);
                    }
                    
                    // Update textarea ID
                    if ($(this).is('textarea')) {
                        var oldId = $(this).attr('id');
                        if (oldId) {
                            var newId = 'faq_answer_' + index;
                            $(this).attr('id', newId);
                        }
                    }
                });
            });
        },
        
        // Show success message
        showSuccessMessage: function(message) {
            var $notice = $('<div class="notice notice-success is-dismissible faq-temp-notice"><p>' + message + '</p></div>');
            $notice.insertAfter('#faq-group-container .faq-group-header');
            
            // Auto-remove after 3 seconds
            setTimeout(function() {
                $notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 3000);
        },
        
        // Show error message in modal
        showError: function(message) {
            $('#ai-faq-group-error p').text(message);
            $('#ai-faq-group-error').show();
        },
        
        // Initialize rich text editor for a FAQ row
        initializeEditorForRow: function($row, index) {
            var self = this;
            var $textarea = $row.find('textarea[name*="[answer]"]');
            if (!$textarea.length) {
                return;
            }

            var textareaId = $textarea.attr('id');
            if (!textareaId) {
                textareaId = 'faq_answer_' + (typeof index !== 'undefined' ? index : Math.floor(Math.random() * 1000000));
                $textarea.attr('id', textareaId);
            }

            // Skip template placeholders
            if (textareaId.indexOf('{{INDEX}}') !== -1) {
                return;
            }

            // If already initialized, skip
            if (typeof tinyMCE !== 'undefined' && tinyMCE.get(textareaId)) {
                return;
            }

            // Remove old instance if wrapper exists
            if ($textarea.closest('.wp-editor-wrap').length > 0) {
                if (typeof wp !== 'undefined' && wp.editor && typeof wp.editor.remove === 'function') {
                    try { 
                        wp.editor.remove(textareaId); 
                    } catch (e) {
                        console.log('Editor removal failed:', e);
                    }
                }
            }

            // Initialize using WordPress editor API with full configuration
            if (typeof wp !== 'undefined' && wp.editor && typeof wp.editor.initialize === 'function') {
                try {
                    // Full WordPress editor configuration matching post/page editors
                    wp.editor.initialize(textareaId, {
                        tinymce: {
                            wpautop: true,
                            plugins: 'lists,paste,tabfocus,wplink,wordpress,image,media,fullscreen,wordpress',
                            toolbar1: 'bold,italic,strikethrough,bullist,numlist,blockquote,hr,alignleft,aligncenter,alignright,link,unlink,wp_more,spellchecker,wp_adv,fullscreen',
                            toolbar2: 'formatselect,underline,alignjustify,forecolor,pastetext,removeformat,charmap,outdent,indent,undo,redo,wp_help,image,media',
                            height: 200,
                            menubar: false,
                            setup: function(editor) {
                                editor.on('change', function() {
                                    editor.save();
                                });
                                
                                // Ensure media buttons work
                                editor.on('init', function() {
                                    // Add media button functionality
                                    if (typeof wp !== 'undefined' && wp.media) {
                                        editor.addButton('wp_media', {
                                            text: 'Media',
                                            icon: 'image',
                                            onclick: function() {
                                                var frame = wp.media({
                                                    title: 'Select Media',
                                                    multiple: false
                                                });
                                                
                                                frame.on('select', function() {
                                                    var attachment = frame.state().get('selection').first().toJSON();
                                                    if (attachment.type === 'image') {
                                                        editor.insertContent('<img src="' + attachment.url + '" alt="' + attachment.alt + '" />');
                                                    } else {
                                                        editor.insertContent('<a href="' + attachment.url + '">' + attachment.title + '</a>');
                                                    }
                                                });
                                                
                                                frame.open();
                                            }
                                        });
                                    }
                                });
                            }
                        },
                        quicktags: { 
                            buttons: 'strong,em,link,blockquote,del,ins,img,ul,ol,li,code,more,close,fullscreen'
                        },
                        mediaButtons: true
                    });
                    
                    // Ensure editor is properly initialized
                    setTimeout(function() {
                        if (typeof tinyMCE !== 'undefined' && tinyMCE.get(textareaId)) {
                            console.log('FAQ Editor initialized successfully:', textareaId);
                        } else {
                            console.log('FAQ Editor initialization may have failed:', textareaId);
                            // Retry initialization
                            self.retryEditorInitialization(textareaId);
                        }
                    }, 500);
                    
                } catch (e) {
                    console.log('WP editor initialization failed:', e);
                    this.retryEditorInitialization(textareaId);
                }
                return;
            }

            // Fallback to TinyMCE directly
            this.retryEditorInitialization(textareaId);
        },
        
        // Retry editor initialization with fallback
        retryEditorInitialization: function(textareaId) {
            var attempts = 0;
            var maxAttempts = 5;
            
            function tryInit() {
                attempts++;
                
                if (typeof tinyMCE !== 'undefined' && tinyMCE.get(textareaId)) {
                    return; // Success
                }
                
                if (attempts < maxAttempts) {
                    // Try TinyMCE initialization
                    if (typeof tinyMCE !== 'undefined') {
                        try {
                            tinyMCE.init({
                                selector: '#' + textareaId,
                                height: 200,
                                menubar: false,
                                plugins: 'lists,paste,tabfocus,wplink,wordpress,image,media,fullscreen',
                                toolbar1: 'bold,italic,strikethrough,bullist,numlist,blockquote,hr,alignleft,aligncenter,alignright,link,unlink,wp_more,spellchecker,wp_adv,fullscreen',
                                toolbar2: 'formatselect,underline,alignjustify,forecolor,pastetext,removeformat,charmap,outdent,indent,undo,redo,wp_help,image,media',
                                wpautop: true,
                                setup: function(editor) {
                                    editor.on('change', function() { 
                                        editor.save(); 
                                    });
                                }
                            });
                        } catch (e) {
                            console.log('TinyMCE fallback failed:', e);
                        }
                    }
                    
                    // Try again after delay
                    setTimeout(tryInit, 200 * attempts);
                } else {
                    console.log('Failed to initialize FAQ editor after', maxAttempts, 'attempts:', textareaId);
                }
            }
            
            setTimeout(tryInit, 100);
        }
    };
    
    // Initialize only on FAQ Group edit pages
    if ($('body').hasClass('post-type-logrfaq_group')) {
        FAQGroupsAdmin.init();
    }

    // Expose for debugging
    window.FAQGroupsAdmin = FAQGroupsAdmin;
    
    // Auto-save draft periodically
    setInterval(function() {
        if ($('#faq-questions-list .faq-question-row').length > 0) {
            var $saveButton = $('#save-post');
            if ($saveButton.length && !$saveButton.prop('disabled')) {
                $saveButton.click();
            }
        }
    }, 300000); // Every 5 minutes
    
    // Handle shortcode copying in list view
    $(document).on('click', '.shortcode-display-input', function() {
        $(this).select();
        
        // Try to copy to clipboard
        try {
            document.execCommand('copy');
            
            var $input = $(this);
            var originalBg = $input.css('background-color');
            
            $input.css('background-color', '#d4edda');
            setTimeout(function() {
                $input.css('background-color', originalBg);
            }, 1000);
            
        } catch (err) {
            console.log('Copy to clipboard failed');
        }
    });
    
    // Enhance form validation
    $('form#post').on('submit', function() {
        var hasValidFAQ = false;
        
        $('#faq-questions-list .faq-question-row').each(function() {
            var question = $(this).find('input[type="text"]').val().trim();
            var answer = $(this).find('textarea').val().trim();
            
            if (question && answer) {
                hasValidFAQ = true;
                return false; // Break loop
            }
        });
        
        return true;
    });
});

// Helper functions available globally
window.aiFAQGroupsHelpers = {
    
    // Validate FAQ data
    validateFAQData: function(faqs) {
        if (!Array.isArray(faqs)) return false;
        
        return faqs.some(function(faq) {
            return faq.question && faq.question.trim() && 
                   faq.answer && faq.answer.trim();
        });
    },
    
    // Clean FAQ data
    cleanFAQData: function(faqs) {
        if (!Array.isArray(faqs)) return [];
        
        return faqs.filter(function(faq) {
            return faq.question && faq.question.trim() && 
                   faq.answer && faq.answer.trim();
        }).map(function(faq) {
            return {
                question: faq.question.trim(),
                answer: faq.answer.trim()
            };
        });
    },
    
    // Export FAQ data as JSON
    exportFAQsAsJSON: function() {
        var faqs = [];
        
        jQuery('#faq-questions-list .faq-question-row').each(function() {
            var question = jQuery(this).find('input[type="text"]').val().trim();
            var answer = jQuery(this).find('textarea').val().trim();
            
            if (question && answer) {
                faqs.push({
                    question: question,
                    answer: answer
                });
            }
        });
        
        return JSON.stringify(faqs, null, 2);
    }
};
