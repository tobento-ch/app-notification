import modals from './../modal/modals.js';

const placeholders = (function(window, document) {
    'use strict';
    
    let modalInit = false;
        
    function handleKeyupEvent(e) {
        const sel = getSelection();
        
        if (!sel) {
            return;
        }
        
        // Make sure we don't go out of bounds:
        if (sel.start >= 2) {
            const twoCharsBeforeCursor = sel.text.slice(sel.start - 2, sel.start);
            
            if (twoCharsBeforeCursor === '{{') {
                showPlaceholders(e, sel);
            } else if (twoCharsBeforeCursor === '}}') {
                modals.get('placeholders').close();
            }
        }
    }
    
    function showPlaceholders(e, selection) {
        const modal = modals.get('placeholders');
        
        if (!modalInit) {
            document.body.append(modal.modalEl);
        }
        
        modalInit = true;
        modal.selection = selection;
        modal.open();
    }
    
    function insertPlaceholder(text) {
        const modal = modals.get('placeholders');
        const sel = modal.selection;
        const start = sel.start-2;

        if (sel.node.nodeType === Node.TEXT_NODE) {
            sel.node.nodeValue = sel.text.slice(0, start) + text;
            
            const range = document.createRange();
            const selection = window.getSelection();

            range.setStart(sel.node, sel.node.length);
            range.collapse(true);
            selection.removeAllRanges();
            selection.addRange(range);
        } else if (sel.node.nodeType === Node.ELEMENT_NODE && ['input', 'textarea'].includes(sel.node.tagName.toLowerCase())) {
            sel.node.value = sel.text.slice(0, start) + text;
            sel.node.focus();
        }
        
        modal.close();
    }
    
    function getSelection() {
        const active = document.activeElement;

        if (active && ['input', 'textarea'].includes(active.tagName.toLowerCase())) {
            return {node: active, start: active.selectionStart, text: active.value};
        }

        const selection = window.getSelection();
        
        if (selection.rangeCount > 0) {
            const range = selection.getRangeAt(0);
            const node = range.startContainer;

            if (node.nodeType === Node.TEXT_NODE) {
                return {node: node, start: range.startOffset, text: node.nodeValue};
            }
        }
        
        return null;
    }

    function searchBlocks() {
        const modal = modals.get('placeholders');
        const input = modal.modalEl.querySelector('input[name="placeholders_search"]');

        if (!input) { return; }

        input.addEventListener('keyup', (e) => {
            const searchTerm = input.value.toLowerCase();

            modal.modalEl.querySelectorAll('[data-placeholder-key]').forEach(el => {
                const contentEl = el.querySelector('[data-placeholder-search]');
                const txtValue = contentEl.textContent || contentEl.innerText;

                if (txtValue.toLowerCase().indexOf(searchTerm) !== -1) {
                    el.classList.remove('display-none');
                } else {
                    el.classList.add('display-none');
                }
            });
        });
        
        modal.modalEl.querySelectorAll('[data-placeholder-key]').forEach(el => {
            el.addEventListener('click', (e) => {
                insertPlaceholder(el.getAttribute('data-placeholder-key'));
            });
        });
    }
    
    document.addEventListener('DOMContentLoaded', (e) => {
        // we add click event globally as not to loose listeners
        // on update DOM e.g. index action.
        document.addEventListener('keyup', (e) => {
            const el = e.target.closest('[data-notification="placeholder"]');
            
            if (el) {
                handleKeyupEvent(e);
            }
        });
        
        searchBlocks();
    });
    
    const placeholders = null;
    return placeholders;
})(window, document);

export default placeholders;