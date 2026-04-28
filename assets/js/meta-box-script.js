/**
 * Meta Box JavaScript
 *
 * @package Logicrays_AI_FAQ_Builder
 */

(function($) {
    'use strict';

    // Initialize when document is ready
    $(document).ready(function() {
        initMetaBoxFunctionality();
    });

    function initMetaBoxFunctionality() {
        // Get settings from localized script
        var settings = window.logicraysaifaqMetaBox|| {};
        var faqIndex = settings.faqCount || 0;
        var postId = settings.postId || 0;
        var nonce = settings.nonce || '';
        var modal = $("#ai-faq-modal");

        // Generate FAQs button click
        $("#generate-faqs-btn").on("click", function() {
            var postTitle = $("#title").val() || settings.postTitle || '';
            var postContent = settings.postContent || '';

            try {
                // Gutenberg (Block Editor)
                if (typeof wp !== "undefined" && wp.data && wp.data.select && !postContent) {
                    var editorSel = wp.data.select("core/editor");
                    if (editorSel && typeof editorSel.getEditedPostContent === "function") {
                        postContent = editorSel.getEditedPostContent() || postContent;
                    }
                    if (!postTitle && typeof editorSel.getEditedPostAttribute === "function") {
                        postTitle = editorSel.getEditedPostAttribute("title") || postTitle;
                    }
                }

                // Classic (TinyMCE)
                if (!postContent && typeof tinymce !== "undefined" && tinymce.activeEditor && !tinymce.activeEditor.isHidden()) {
                    postContent = tinymce.activeEditor.getContent({
                        format: "text"
                    });
                }

                // Raw textarea fallback
                if (!postContent) {
                    postContent = $("#content").val() || "";
                }

            } catch (e) {
                console.error('Error getting editor content:', e);
            }

            // Strip HTML tags
            var cleanText = $("<div>").html(postContent).text();

            // Remove shortcodes
            cleanText = cleanText.replace(/\[.*?\]/g, "");

            // Limit to 30 words
            var words = cleanText.trim().split(/\s+/).slice(0, 30).join(" ");

            $("#ai-faq-title").val(postTitle);
            $("#ai-faq-description").val(words);
            modal.show();
        });

        // Modal close handlers
        $(".ai-faq-modal-close, #ai-faq-cancel-btn").on("click", function() {
            modal.hide();
            $("#ai-faq-error").hide();
        });

        // Create FAQs with AI
        $("#ai-faq-create-btn").on("click", function() {
            var button = $(this);
            var title = $("#ai-faq-title").val().trim();
            var description = $("#ai-faq-description").val().trim();

            $("#ai-faq-loading").show();
            $("#ai-faq-error").hide();
            button.prop("disabled", true);

            $.ajax({
                url: ajaxurl,
                type: "POST",
                data: {
                    action: "logrfaq_generate_faqs",
                    post_id: postId,
                    title: title,
                    description: description,
                    nonce: nonce
                },
                success: function(response) {
                    $("#ai-faq-loading").hide();
                    button.prop("disabled", false);

                    if (response.success) {
                        $("#faq-questions-list").html(response.data.html);
                        faqIndex = response.data.count || 0;

                        // Initialize editors for all new FAQ rows
                        setTimeout(function() {
                            $("#faq-questions-list .faq-question-row").each(function(index) {
                                initializeEditorForRow($(this), index);
                            });
                        }, 100);

                        modal.hide();
                        showSuccessNotice(settings.i18n.faqsGenerated || 'FAQs generated successfully.');
                    } else {
                        var errorMessage = settings.i18n.errorOccurred || 'An error occurred. Please try again.';
                        if (response && response.data) {
                            if (typeof response.data === 'string') {
                                errorMessage = response.data;
                            } else if (response.data.message) {
                                errorMessage = response.data.message;
                            }
                        }
                        $("#ai-faq-error").text(errorMessage).show();
                    }
                },
                error: function() {
                    $("#ai-faq-loading").hide();
                    button.prop("disabled", false);
                    $("#ai-faq-error").text(settings.i18n.unexpectedError).show();
                }
            });
        });

        // Add new FAQ question manually
        var aiFaqAdding = false;
        $(document)
            .off("click.aiFaqAdd", '#group-add-faq-question-btn')
            .on("click.aiFaqAdd", '#group-add-faq-question-btn', function(e) {
               
                e.preventDefault();
                e.stopPropagation();
                if (aiFaqAdding) {
                    return;
                }
                aiFaqAdding = true;

                var template = $("#faq-questions-template").html();
                var newRow = template.replace(/{{INDEX}}/g, faqIndex);
                var $newRow = $(newRow);
                $("#faq-questions-list").append($newRow);

                // Open the new row
                $newRow.find(".faq-question-content").show();
                $newRow.find(".faq-toggle-btn .dashicons")
                    .removeClass("dashicons-arrow-up-alt2")
                    .addClass("dashicons-arrow-down-alt2");

                // Focus on the question field
                $newRow.find("input[type=\"text\"]").focus();

                // Initialize the rich text editor
                setTimeout(function() {
                    initializeEditorForRow($newRow, faqIndex);
                    aiFaqAdding = false;
                }, 100);

                faqIndex++;
                updateFAQNumbers();
            });

        // Remove FAQ question
        $(document)
            .off("click.aiFaqRemove", ".faq-remove-btn")
            .on("click.aiFaqRemove", ".faq-remove-btn", function(e) {
                e.preventDefault();
                if (confirm(settings.i18n.confirmRemove || 'Are you sure you want to remove this FAQ?')) {
                    $(this).closest(".faq-question-row").remove();
                    updateFAQNumbers();
                }
            });

        // Toggle FAQ content
        $(document)
            .off("click.aiFaqToggle", "#faq-group-container .faq-toggle-btn")
            .on("click.aiFaqToggle", "#faq-group-container .faq-toggle-btn", function(e) {
                e.preventDefault();
                e.stopPropagation();

                var $row = $(this).closest(".faq-question-row");
                var content = $row.find(".faq-question-content");
                var icon = $(this).find(".dashicons");

                content.stop(true, true).slideToggle(200, function() {
                    if (content.is(":visible")) {
                        icon.removeClass("dashicons-arrow-up-alt2").addClass("dashicons-arrow-down-alt2");
                    } else {
                        icon.removeClass("dashicons-arrow-down-alt2").addClass("dashicons-arrow-up-alt2");
                    }
                });
            });

        // Initialize existing editors
        $("#faq-questions-list .faq-question-row").each(function(index) {
            var $row = $(this);
            var editorId = $row.find("textarea.faq-answer-textarea").attr("id");
            if (editorId) {
                setTimeout(function() {
                    initializeEditorForRow($row, index);
                }, 100);
            }
        });
    }

    /**
     * Initialize rich text editor for a FAQ row
     */
    function initializeEditorForRow($row, index) {
        var $textarea = $row.find("textarea[name*=\"[answer]\"]");
        if (!$textarea.length) {
            return;
        }

        var textareaId = $textarea.attr("id");
        if (!textareaId) {
            textareaId = "ai_faq_answer_" + (typeof index !== "undefined" ? index : Math.floor(Math.random() * 1000000));
            $textarea.attr("id", textareaId);
        }

        // Check if already initialized
        if (typeof tinyMCE !== "undefined" && tinyMCE.get(textareaId)) {
            return;
        }

        // Remove existing editor wrapper if present
        if ($textarea.closest(".wp-editor-wrap").length > 0) {
            if (typeof wp !== "undefined" && wp.editor && typeof wp.editor.remove === "function") {
                try {
                    wp.editor.remove(textareaId);
                } catch (e) {
                    console.error('Error removing editor:', e);
                }
            }
        }

        // Initialize WordPress editor
        if (typeof wp !== "undefined" && wp.editor && typeof wp.editor.initialize === "function") {
            window.tinyMCEPreInit = window.tinyMCEPreInit || {
                mceInit: {},
                qtInit: {}
            };
            
            window.tinyMCEPreInit.mceInit[textareaId] = {
                selector: "#" + textareaId,
                wpautop: true,
                plugins: "lists,paste,tabfocus,wplink,wordpress",
                toolbar1: "bold,italic,strikethrough,bullist,numlist,blockquote,hr,alignleft,aligncenter,alignright,link,unlink,wp_more,spellchecker,wp_adv",
                toolbar2: "formatselect,underline,alignjustify,forecolor,pastetext,removeformat,charmap,outdent,indent,undo,redo,wp_help",
                height: 200,
                menubar: false
            };
            
            window.tinyMCEPreInit.qtInit[textareaId] = {
                id: textareaId,
                buttons: "strong,em,link,blockquote,del,ins,img,ul,ol,li,code,more,close"
            };
            
            wp.editor.initialize(textareaId, {
                tinymce: window.tinyMCEPreInit.mceInit[textareaId],
                quicktags: window.tinyMCEPreInit.qtInit[textareaId],
                mediaButtons: true
            });
            return;
        }

        // Fallback to basic TinyMCE
        if (typeof tinyMCE !== "undefined") {
            tinyMCE.init({
                selector: "#" + textareaId,
                height: 200,
                menubar: false,
                plugins: "lists,paste,tabfocus,wplink,wordpress",
                toolbar1: "bold,italic,strikethrough,bullist,numlist,blockquote,hr,alignleft,aligncenter,alignright,link,unlink,wp_more,spellchecker,wp_adv",
                toolbar2: "formatselect,underline,alignjustify,forecolor,pastetext,removeformat,charmap,outdent,indent,undo,redo,wp_help",
                wpautop: true,
                setup: function(editor) {
                    editor.on("change", function() {
                        editor.save();
                    });
                }
            });
        }
    }

    /**
     * Update FAQ numbers
     */
    function updateFAQNumbers() {
        $("#faq-questions-list .faq-question-row").each(function(index) {
            $(this).attr("data-index", index);
            $(this).find(".faq-number").text(index + 1);
            $(this).find("input, textarea").each(function() {
                var name = $(this).attr("name");
                if (name) {
                    $(this).attr("name", name.replace(/\[\d+\]/, "[" + index + "]"));
                }
            });
        });
    }

    /**
     * Show success notice
     */
    function showSuccessNotice(message) {
        var notice = $("<div class=\"notice notice-success is-dismissible\"><p>" + message + "</p></div>");
        notice.insertAfter("#generate-faqs-btn");
        setTimeout(function() {
            notice.fadeOut(function() {
                $(this).remove();
            });
        }, 3000);
    }

})(jQuery);
