/**
 * TadFiles 附件元件：刪除、排序、旋轉、下載，以及選檔後的數量與大小檢查。
 *
 * 事件統一掛在 document，以 data-tf-* 屬性判斷動作，因此以 AJAX 載入的清單也能直接使用，
 * 也不會產生全域函式與其他腳本衝突。
 */
(function () {
    'use strict';

    if (window.tadFilesLoaded) {
        return;
    }
    window.tadFilesLoaded = true;

    var ACTIONS = '[data-tf-delete], [data-tf-move], [data-tf-rotate], [data-tf-download]';
    var configs = new WeakMap();
    var queues = new WeakMap();
    var timers = new WeakMap();
    var drag = null;

    // ---------------------------------------------------------------- 共用

    function widgetOf(element) {
        return element.closest('[data-tad-files]');
    }

    function configOf(widget) {
        if (!configs.has(widget)) {
            configs.set(widget, JSON.parse(widget.getAttribute('data-tad-files')));
        }
        return configs.get(widget);
    }

    function itemsOf(list) {
        return Array.prototype.slice.call(list.children);
    }

    function fill(text, values) {
        return text.replace(/\{(\w+)\}/g, function (match, key) {
            return key in values ? values[key] : match;
        });
    }

    // 先清空再延遲寫入，重新取得焦點時報讀軟體才不會漏念
    function announce(widget, message) {
        var status = widget.querySelector('[data-tf-status]');
        status.textContent = '';
        clearTimeout(timers.get(widget));
        timers.set(widget, setTimeout(function () {
            status.textContent = message;
        }, 400));
    }

    function request(widget, op, values) {
        var config = configOf(widget);
        var body = new URLSearchParams();
        body.set('op', op);
        body.set('key', config.key);
        body.set('XOOPS_TOKEN_REQUEST', config.token);
        Object.keys(values).forEach(function (name) {
            [].concat(values[name]).forEach(function (value) {
                body.append(name, value);
            });
        });

        return fetch(config.endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { Accept: 'application/json' },
            body: body
        }).then(function (response) {
            return response.json();
        }).catch(function () {
            return { ok: false };
        }).then(function (result) {
            if (!result.ok) {
                throw new Error(result.message || config.text.failed);
            }
            return result;
        });
    }

    function showError(widget, error) {
        if (window.Swal) {
            window.Swal.fire({ icon: 'error', title: configOf(widget).text.errorTitle, text: error.message });
        } else {
            window.alert(error.message);
        }
    }

    // ---------------------------------------------------------------- 刪除

    function confirmDelete(widget, name) {
        var text = configOf(widget).text;
        if (!window.Swal) {
            return Promise.resolve(window.confirm(text.confirmTitle + '\n' + name));
        }

        return window.Swal.fire({
            icon: 'warning',
            title: text.confirmTitle,
            text: name,
            showCancelButton: true,
            confirmButtonText: text.confirm,
            cancelButtonText: text.cancel,
            confirmButtonColor: '#8b0000',
            cancelButtonColor: '#4d4d4d',
            focusCancel: true,
            returnFocus: false
        }).then(function (result) {
            return result.isConfirmed;
        });
    }

    function removeItem(button) {
        var widget = widgetOf(button);
        var item = button.closest('[data-tf-item]');
        var name = item.getAttribute('data-tf-name');

        confirmDelete(widget, name).then(function (confirmed) {
            if (!confirmed) {
                button.focus();
                return null;
            }
            button.disabled = true;

            return request(widget, 'delete', { files_sn: item.getAttribute('data-tf-item') }).then(function () {
                if (configOf(widget).reload) {
                    window.location.reload();
                    return;
                }
                var next = item.nextElementSibling || item.previousElementSibling;
                var list = item.parentNode;
                item.remove();
                announce(widget, fill(configOf(widget).text.deleted, { name: name }));
                if (next) {
                    refreshMoves(list);
                    next.querySelector('[data-tf-delete]').focus();
                } else {
                    emptied(widget);
                }
            }).catch(function (error) {
                button.disabled = false;
                button.focus();
                showError(widget, error);
            });
        });
    }

    // 刪到沒有檔案時收起清單；必須上傳的欄位要恢復必填
    function emptied(widget) {
        widget.querySelectorAll('[data-tf-list], [data-tf-hint]').forEach(function (element) {
            element.hidden = true;
        });
        var form = widget.closest('[data-tf-form]');
        var input = form && form.querySelector('input[type="file"]');
        if (!input) {
            return;
        }
        if (JSON.parse(form.getAttribute('data-tf-form')).required) {
            input.classList.add('validate[required]');
            input.setAttribute('aria-required', 'true');
        }
        input.focus();
    }

    // ---------------------------------------------------------------- 排序

    function place(list, item, before) {
        if (typeof list.moveBefore === 'function') {
            list.moveBefore(item, before);
        } else {
            list.insertBefore(item, before);
        }
    }

    // 變更順序後，讓項目從原位置滑到新位置
    function animate(list, change) {
        var items = itemsOf(list);
        var before = items.map(function (item) {
            return item.getBoundingClientRect();
        });
        change();
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !items[0].animate) {
            return;
        }
        var after = items.map(function (item) {
            return item.getBoundingClientRect();
        });
        items.forEach(function (item, index) {
            var x = before[index].left - after[index].left;
            var y = before[index].top - after[index].top;
            if (x || y) {
                item.animate([{ translate: x + 'px ' + y + 'px' }, { translate: '0 0' }], { duration: 180, easing: 'ease-out' });
            }
        });
    }

    function refreshMoves(list) {
        itemsOf(list).forEach(function (item, index, items) {
            var up = item.querySelector('[data-tf-move="-1"]');
            var down = item.querySelector('[data-tf-move="1"]');
            if (up && down) {
                up.disabled = index === 0;
                down.disabled = index === items.length - 1;
            }
        });
    }

    // 依序送出，連續移動時不會讓較早的順序蓋掉較晚的；失敗時還原畫面
    function saveOrder(list, item, previous) {
        var widget = widgetOf(list);
        var ids = itemsOf(list).map(function (entry) {
            return entry.getAttribute('data-tf-item');
        });
        var queue = (queues.get(widget) || Promise.resolve()).then(function () {
            return request(widget, 'sort', { 'ids[]': ids });
        }).then(function () {
            announce(widget, fill(configOf(widget).text.moved, {
                name: item.getAttribute('data-tf-name'),
                pos: ids.indexOf(item.getAttribute('data-tf-item')) + 1,
                total: ids.length
            }));
        }).catch(function (error) {
            animate(list, function () {
                // 等待期間已刪除的項目不可再放回清單
                previous.filter(function (entry) {
                    return entry.parentNode === list;
                }).forEach(function (entry) {
                    place(list, entry, null);
                });
            });
            refreshMoves(list);
            showError(widget, error);
        });
        queues.set(widget, queue);
    }

    function step(button) {
        var delta = Number(button.getAttribute('data-tf-move'));
        var item = button.closest('[data-tf-item]');
        var list = item.parentNode;
        var previous = itemsOf(list);
        var target = previous.indexOf(item) + delta;
        if (target < 0 || target >= previous.length) {
            return;
        }

        animate(list, function () {
            place(list, item, delta < 0 ? previous[target] : previous[target + 1] || null);
            item.scrollIntoView({ block: 'nearest' });
        });
        refreshMoves(list);
        // 移到最前或最後時原按鈕會停用，焦點改到同一項目的另一個按鈕
        (button.disabled ? item.querySelector('[data-tf-move="' + -delta + '"]') : button).focus({ preventScroll: true });
        saveOrder(list, item, previous);
    }

    // 指標目前位置之後的第一個項目；沒有則代表放到最後
    function dropTarget() {
        var grid = drag.list.classList.contains('tad-files__list--thumb');
        return itemsOf(drag.list).filter(function (item) {
            return item !== drag.item;
        }).find(function (item) {
            var rect = item.getBoundingClientRect();
            if (!grid) {
                return drag.y < rect.top + rect.height / 2;
            }
            return drag.y < rect.top || (drag.y <= rect.bottom && drag.x < rect.left + rect.width / 2);
        }) || null;
    }

    function clearMarker() {
        drag.list.querySelectorAll('.tad-files__item--before, .tad-files__item--after').forEach(function (item) {
            item.classList.remove('tad-files__item--before', 'tad-files__item--after');
        });
    }

    function updateDrag() {
        drag.item.style.translate = (drag.x + window.scrollX - drag.startX) + 'px ' + (drag.y + window.scrollY - drag.startY) + 'px';
        clearMarker();
        drag.before = dropTarget();
        drag.changed = drag.before !== drag.item.nextElementSibling;
        if (!drag.changed) {
            return;
        }
        if (drag.before) {
            drag.before.classList.add('tad-files__item--before');
        } else {
            drag.list.lastElementChild.classList.add('tad-files__item--after');
        }
    }

    // 指標靠近視窗上下緣時自動捲動，才能拖到畫面外的位置
    function autoScroll() {
        if (!drag) {
            return;
        }
        var edge = 60;
        var speed = drag.y < edge ? drag.y - edge : Math.max(0, drag.y - (window.innerHeight - edge));
        if (speed) {
            window.scrollBy({ top: Math.max(-20, Math.min(20, speed / 3)), behavior: 'instant' });
            updateDrag();
        }
        drag.frame = requestAnimationFrame(autoScroll);
    }

    function startDrag(event, handle) {
        var item = handle.closest('[data-tf-item]');
        event.preventDefault();
        drag = {
            pointer: event.pointerId,
            item: item,
            list: item.parentNode,
            x: event.clientX,
            y: event.clientY,
            startX: event.clientX + window.scrollX,
            startY: event.clientY + window.scrollY,
            before: item.nextElementSibling,
            changed: false
        };
        handle.setPointerCapture(event.pointerId);
        item.classList.add('tad-files__item--dragging');
        document.documentElement.classList.add('tad-files-dragging');
        drag.frame = requestAnimationFrame(autoScroll);
    }

    function endDrag(commit) {
        var current = drag;
        var previous = itemsOf(current.list);
        cancelAnimationFrame(current.frame);
        clearMarker();
        drag = null;
        document.documentElement.classList.remove('tad-files-dragging');
        animate(current.list, function () {
            current.item.style.translate = '';
            if (commit && current.changed) {
                place(current.list, current.item, current.before);
            }
        });
        current.item.classList.remove('tad-files__item--dragging');
        if (commit && current.changed) {
            refreshMoves(current.list);
            saveOrder(current.list, current.item, previous);
        }
    }

    // ---------------------------------------------------------------- 旋轉與下載

    function refresh(url) {
        return url.split('?')[0] + '?t=' + Date.now();
    }

    function rotate(button) {
        var widget = widgetOf(button);
        var item = button.closest('[data-tf-item]');
        button.disabled = true;
        request(widget, 'rotate', {
            files_sn: item.getAttribute('data-tf-item'),
            direction: button.getAttribute('data-tf-rotate')
        }).then(function (result) {
            var image = item.querySelector('[data-tf-image]');
            var link = image.closest('a');
            var note = item.querySelector('.tad-files__note');
            image.src = refresh(image.src);
            if (link) {
                link.href = refresh(link.href);
            }
            if (note && result.note) {
                note.textContent = result.note;
            }
            announce(widget, fill(configOf(widget).text.rotated, { name: item.getAttribute('data-tf-name') }));
        }).catch(function (error) {
            showError(widget, error);
        }).then(function () {
            button.disabled = false;
            button.focus({ preventScroll: true });
        });
    }

    // 不使用 download 屬性：檔案由伺服器標示為附件，失敗時才能看到伺服器回應的訊息
    function download(button) {
        var link = document.createElement('a');
        link.href = button.getAttribute('data-tf-download');
        link.rel = 'nofollow';
        document.body.appendChild(link);
        link.click();
        link.remove();
    }

    // ---------------------------------------------------------------- 選檔檢查

    function checkFiles(input, form) {
        var rules = JSON.parse(form.getAttribute('data-tf-form'));
        var error = form.querySelector('[data-tf-error]');
        var files = Array.prototype.slice.call(input.files);
        var tooLarge = files.find(function (file) {
            return rules.maxSize > 0 && file.size > rules.maxSize * 1048576;
        });
        var message = '';
        if (rules.maxFiles > 0 && files.length > rules.maxFiles) {
            message = fill(rules.tooMany, { max: rules.maxFiles });
        } else if (tooLarge) {
            message = fill(rules.tooLarge, { name: tooLarge.name, max: rules.maxSize });
        }
        error.textContent = message;
        error.hidden = !message;
        if (message) {
            input.value = '';
            input.setAttribute('aria-invalid', 'true');
        } else {
            input.removeAttribute('aria-invalid');
        }
    }

    // ---------------------------------------------------------------- 事件

    document.addEventListener('click', function (event) {
        var button = event.target.closest ? event.target.closest(ACTIONS) : null;
        if (!button || button.disabled) {
            return;
        }
        event.preventDefault();
        if (button.hasAttribute('data-tf-download')) {
            download(button);
        } else if (button.hasAttribute('data-tf-delete')) {
            removeItem(button);
        } else if (button.hasAttribute('data-tf-rotate')) {
            rotate(button);
        } else {
            step(button);
        }
    });

    document.addEventListener('change', function (event) {
        var input = event.target;
        var form = input.type === 'file' ? input.closest('[data-tf-form]') : null;
        if (form) {
            checkFiles(input, form);
        }
    });

    document.addEventListener('pointerdown', function (event) {
        var handle = event.target.closest ? event.target.closest('[data-tf-drag]') : null;
        if (handle && !drag && event.button === 0 && event.isPrimary) {
            startDrag(event, handle);
        }
    });

    document.addEventListener('pointermove', function (event) {
        if (drag && event.pointerId === drag.pointer) {
            drag.x = event.clientX;
            drag.y = event.clientY;
            updateDrag();
        }
    });

    document.addEventListener('pointerup', function (event) {
        if (drag && event.pointerId === drag.pointer) {
            endDrag(true);
        }
    });

    ['pointercancel', 'lostpointercapture'].forEach(function (type) {
        document.addEventListener(type, function (event) {
            if (drag && event.pointerId === drag.pointer) {
                endDrag(false);
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (drag && event.key === 'Escape') {
            event.preventDefault();
            endDrag(false);
        }
    });
})();
