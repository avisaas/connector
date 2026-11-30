(function () {
    if (window.avisaasConnectorBound) {
        return;
    }

    window.avisaasConnectorBound = true;

    var scope = '.avisaas-connector ';

    function each(list, callback) {
        Array.prototype.forEach.call(list, callback);
    }

    function setMenu(toggle, open) {
        var row = toggle.closest('.ext-row');
        var confirmBox = row.querySelector('[role="dialog"]');

        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        row.querySelector('[role="menu"]').hidden = !open;

        if (confirmBox) {
            confirmBox.hidden = true;
            confirmBox.querySelector('input').checked = false;
        }
    }

    function openConfirm(item) {
        var row = item.closest('.ext-row');
        var confirmBox = row.querySelector('[role="dialog"]');

        row.querySelector('[role="menu"]').hidden = true;
        confirmBox.hidden = false;
        confirmBox.focus();
    }

    function cancelConfirm(button) {
        var toggle = button.closest('.ext-row').querySelector('[data-connector-menu]');

        setMenu(toggle, false);
        toggle.focus();
    }

    function closeMenus(except) {
        each(document.querySelectorAll(scope + '[data-connector-menu][aria-expanded="true"]'), function (toggle) {
            if (toggle !== except) {
                setMenu(toggle, false);
            }
        });
    }

    function showTab(tab) {
        var card = tab.closest('.card');
        var entries = card.querySelector('[data-connector-entries]').children;
        var empty = card.querySelector('[data-connector-empty]');
        var wanted = ' ' + tab.getAttribute('data-connector-tab') + ' ';
        var shown = 0;
        var groupHasRows = false;

        for (var i = entries.length - 1; i >= 0; i--) {
            var entry = entries[i];

            if (entry.classList.contains('group')) {
                entry.hidden = !groupHasRows;
                groupHasRows = false;
                continue;
            }

            if (!entry.hasAttribute('data-grouped')) {
                groupHasRows = false;
            }

            entry.hidden = (' ' + entry.getAttribute('data-tabs') + ' ').indexOf(wanted) === -1;

            if (!entry.hidden) {
                shown++;
                groupHasRows = groupHasRows || entry.hasAttribute('data-grouped');
            }
        }

        empty.hidden = shown > 0;
        empty.textContent = tab.getAttribute('data-empty');

        each(card.querySelectorAll('[data-connector-tab]'), function (other) {
            other.setAttribute('aria-selected', other === tab ? 'true' : 'false');
        });
    }

    function openDetails(key) {
        var dialog = document.getElementById('connector-details-' + key);

        if (dialog && typeof dialog.showModal === 'function') {
            dialog.showModal();
        }
    }

    var handlers = { install: 'onInstall', update: 'onUpdate', 'self-update': 'onSelfUpdate', delete: 'onDelete' };
    var toggles = { enable: 'onEnable', disable: 'onDisable' };
    var verbs = { install: 'Installing', update: 'Updating', 'self-update': 'Updating', delete: 'Deleting' };
    var stopped = { 'self-update': 'update', delete: 'delete' };
    var failedMessage = 'Something went wrong. Reload the page and try again.';
    var savedRows = {};

    function stoppedMessage(action) {
        return 'The page stopped waiting, but the ' + (stopped[action] || 'install') + ' may still be running. Reload this page in a few minutes to see the result.';
    }

    function rowFor(key) {
        return document.getElementById('connector-row-' + key);
    }

    function make(tag, className, text) {
        var node = document.createElement(tag);

        if (className) {
            node.className = className;
        }

        if (text !== undefined) {
            node.textContent = text;
        }

        return node;
    }

    function progressSlot(text) {
        var slot = make('div', 'progress');
        var bar = make('div', 'bar');
        var label = make('div', 'lbl');
        var message = make('span');

        slot.setAttribute('role', 'status');
        bar.setAttribute('aria-hidden', 'true');
        bar.appendChild(make('i', 'ind'));
        message.appendChild(make('i', 'fa fa-circle-notch spin'));
        message.appendChild(document.createTextNode(' ' + text));
        label.appendChild(message);
        slot.appendChild(bar);
        slot.appendChild(label);

        return slot;
    }

    function setActionsDisabled(disabled) {
        each(document.querySelectorAll(scope + '[data-connector-action]'), function (button) {
            button.disabled = disabled;
        });
    }

    function restoreRow(key) {
        var row = rowFor(key);

        if (row && savedRows[key]) {
            row.replaceWith(savedRows[key].cloneNode(true));
        }
    }

    function showNote(key, text) {
        var row = rowFor(key);

        if (!row) {
            return;
        }

        var note = make('p', 'note', text);

        each(row.querySelectorAll('.note'), function (old) {
            old.remove();
        });

        note.setAttribute('role', 'alert');
        row.appendChild(note);
    }

    function showSelfFail(key, reply, name) {
        var row = rowFor(key);
        var fail = make('div', 'fail');
        var heading = make('h4');
        var acts = make('div', 'acts');
        var dismiss = make('button', 'btn ghost', 'Dismiss');

        fail.setAttribute('role', 'alert');
        heading.appendChild(make('i', 'fa fa-triangle-exclamation'));
        heading.appendChild(document.createTextNode(' ' + name + ' could not be updated from here'));
        fail.appendChild(heading);
        fail.appendChild(make('p', '', reply.message));

        if (reply.state === 'failed' || reply.state === 'busy') {
            var again = make('button', 'btn', 'Try again');

            again.setAttribute('type', 'button');
            again.setAttribute('data-connector-action', 'self-update');
            again.setAttribute('data-product', key);
            again.setAttribute('data-name', name);
            acts.appendChild(again);
        }

        dismiss.setAttribute('type', 'button');
        dismiss.setAttribute('data-connector-dismiss', '');
        acts.appendChild(dismiss);
        fail.appendChild(acts);
        row.appendChild(fail);
    }

    function showFlash(jqXHR) {
        var flash = jqXHR.responseJSON && jqXHR.responseJSON.X_IGNITER_FLASH_MESSAGES;

        if (!flash || !window.jQuery.ti || !window.jQuery.ti.flashMessage) {
            return false;
        }

        each(flash, function (message) {
            window.jQuery.ti.flashMessage(message);
        });

        return true;
    }

    function settle(key, action, reply, name) {
        setActionsDisabled(false);

        var row = rowFor(key);

        if (row && row.querySelector('.progress')) {
            restoreRow(key);

            if (reply) {
                showSelfFail(key, reply, name);
            } else {
                showNote(key, stoppedMessage(action));
            }
        }
    }

    function purgeChoice(button) {
        var box = button.closest('.confirm');
        var ticked = box ? box.querySelector('input').checked : button.getAttribute('data-purge') === '1';

        return ticked ? '1' : '0';
    }

    function startRun(button) {
        var action = button.getAttribute('data-connector-action');
        var key = button.getAttribute('data-product');
        var name = button.getAttribute('data-name');
        var row = rowFor(key);

        if (!handlers[action] || !row || !window.jQuery) {
            return;
        }

        var payload = { product: key };

        if (action === 'delete') {
            payload.purge = purgeChoice(button);
        }

        closeMenus(null);

        var saved = row.cloneNode(true);

        each(saved.querySelectorAll('.fail, .note'), function (node) {
            node.remove();
        });

        savedRows[key] = saved;

        each(row.querySelectorAll('.fail, .note, .ac'), function (node) {
            node.remove();
        });

        row.querySelector('.st').replaceWith(progressSlot(verbs[action] + ' ' + name + '. This can take a few minutes. Don\'t close this page.'));
        setActionsDisabled(true);

        window.jQuery(row).request(handlers[action], {
            data: payload,
            error: function (jqXHR) {
                if (showFlash(jqXHR)) {
                    restoreRow(key);
                }
            },
        }).always(function (data) {
            if (!(data && data.X_IGNITER_REDIRECT)) {
                settle(key, action, data && data.avisaasSelfUpdate, name);
            }
        });
    }

    function toggleExtension(button) {
        var key = button.getAttribute('data-product');
        var row = rowFor(key);

        if (!row || !window.jQuery) {
            return;
        }

        closeMenus(null);
        setActionsDisabled(true);

        window.jQuery(row).request(toggles[button.getAttribute('data-connector-action')], {
            data: { product: key },
            error: function (jqXHR) {
                if (!showFlash(jqXHR)) {
                    showNote(key, failedMessage);
                }
            },
        }).always(function (data) {
            if (!(data && data.X_IGNITER_REDIRECT)) {
                setActionsDisabled(false);
            }
        });
    }

    function runAction(button) {
        if (toggles[button.getAttribute('data-connector-action')]) {
            toggleExtension(button);
        } else {
            startRun(button);
        }
    }

    function selectText(node) {
        var range = document.createRange();
        var selection = window.getSelection();

        range.selectNodeContents(node);
        selection.removeAllRanges();
        selection.addRange(range);
    }

    function copyCommands(button) {
        var code = button.closest('.cmd').querySelector('code');
        var label = Array.prototype.find.call(button.childNodes, function (node) {
            return node.nodeType === Node.TEXT_NODE;
        });
        var original = label.textContent;

        function copied() {
            label.textContent = ' Copied';
            setTimeout(function () {
                label.textContent = original;
            }, 1500);
        }

        function selectInstead() {
            selectText(code);

            if (document.execCommand('copy')) {
                copied();
            }
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(code.textContent).then(copied, selectInstead);
        } else {
            selectInstead();
        }
    }

    var stripeUrl = 'https://js.stripe.com/v3/';
    var termsPattern = /^https:\/\/avisaas\.com\//;
    var paymentFailedMessage = 'We couldn\'t open the payment page. Please try again in a moment.';
    var paidTitle = 'Payment received';
    var collectFallback = { title: paidTitle, lines: ['Your payment went through. Your key is on its way by email.'], key: null, installKeys: [] };
    var collectEveryMs = 2000;
    var collectGiveUpMs = 60000;
    var installRetryMs = 4000;
    var installRetries = 3;
    var payments = new WeakMap();
    var stripeLoading = null;

    function paymentState(dialog) {
        if (!payments.has(dialog)) {
            payments.set(dialog, { run: 0, active: false, checkout: null, paid: false, installing: false, installKeys: [] });
        }

        return payments.get(dialog);
    }

    function payNode(dialog, name) {
        return dialog.querySelector('[data-pay-' + name + ']');
    }

    function loadStripe() {
        if (window.Stripe) {
            return Promise.resolve(window.Stripe);
        }

        if (!stripeLoading) {
            stripeLoading = new Promise(function (resolve, reject) {
                var script = document.createElement('script');

                script.src = stripeUrl;
                script.onload = function () {
                    resolve(window.Stripe);
                };
                script.onerror = function () {
                    script.remove();
                    stripeLoading = null;
                    reject(new Error('Stripe.js did not load'));
                };
                document.head.appendChild(script);
            });
        }

        return stripeLoading;
    }

    function syncContinue(dialog) {
        var proceed = dialog.querySelector('[data-connector-pay-continue]');

        if (proceed) {
            proceed.disabled = paymentState(dialog).active || !dialog.querySelector('[data-pay-choice]:checked');
        }
    }

    function setStatus(dialog, text) {
        var node = payNode(dialog, 'status');

        node.textContent = '';

        if (text) {
            node.appendChild(make('i', 'fa fa-circle-notch spin'));
            node.appendChild(document.createTextNode(' ' + text));
        }
    }

    function showActions(dialog, offer, busy) {
        each(['close', 'later', 'install'], function (name) {
            var button = payNode(dialog, name);

            button.hidden = name === 'close' ? offer : !offer;
            button.disabled = busy;
        });
    }

    function resetPayment(dialog) {
        var state = paymentState(dialog);
        var lines = payNode(dialog, 'lines');

        state.run++;
        state.active = false;
        state.paid = false;
        state.installing = false;
        state.installKeys = [];

        if (state.checkout) {
            state.checkout.destroy();
            state.checkout = null;
        }

        setStatus(dialog, '');
        payNode(dialog, 'error').textContent = '';
        lines.textContent = '';
        lines.hidden = true;
        payNode(dialog, 'mount').textContent = '';
        payNode(dialog, 'done').textContent = '';
        payNode(dialog, 'form').hidden = false;
        showActions(dialog, false, false);
        syncContinue(dialog);

        return state;
    }

    function failPayment(dialog, text) {
        resetPayment(dialog);
        payNode(dialog, 'error').textContent = text;
    }

    function titleNode(text) {
        var title = make('p', 'pay-title');

        title.appendChild(make('i', 'fa fa-circle-check'));
        title.appendChild(document.createTextNode(' ' + text));

        return title;
    }

    function showCollected(dialog, state, outcome) {
        var done = payNode(dialog, 'done');
        var offer = Array.isArray(outcome.installKeys) && outcome.installKeys.length > 0;

        state.installKeys = offer ? outcome.installKeys : [];
        done.textContent = '';
        done.appendChild(titleNode(String(outcome.title)));

        if (typeof outcome.key === 'string' && outcome.key !== '') {
            var box = make('div', 'pay-key');

            box.appendChild(make('p', 'pay-keycap', 'Your licence key. It is shown only once, so keep a copy.'));
            box.appendChild(make('code', 'pay-keyval', outcome.key));
            done.appendChild(box);
        }

        each(Array.isArray(outcome.lines) ? outcome.lines : [], function (line) {
            done.appendChild(make('p', 'pay-line', String(line)));
        });

        setStatus(dialog, '');
        showActions(dialog, offer, false);
        payNode(dialog, offer ? 'install' : 'close').focus();
    }

    function collectPayment(dialog, state, sessionId) {
        var run = state.run;
        var finished = false;

        function finish(outcome) {
            if (!finished && run === state.run) {
                finished = true;
                showCollected(dialog, state, outcome);
            }
        }

        function ask() {
            if (finished || run !== state.run) {
                return;
            }

            window.jQuery(dialog).request('onCollectPayment', {
                data: { session_id: sessionId },
                success: function (data) {
                    var collect = data && data.collect;

                    if (collect && collect.status === 'pending') {
                        setTimeout(ask, collectEveryMs);
                    } else {
                        finish(collect && collect.status === 'done' ? collect : collectFallback);
                    }
                },
                error: function () {
                    finish(collectFallback);
                },
            });
        }

        setTimeout(function () {
            finish(collectFallback);
        }, collectGiveUpMs);
        ask();
    }

    function paymentComplete(dialog, sessionId) {
        var state = resetPayment(dialog);

        state.paid = true;
        payNode(dialog, 'form').hidden = true;
        payNode(dialog, 'done').appendChild(titleNode(paidTitle));
        setStatus(dialog, 'Getting your key ready\u2026');
        payNode(dialog, 'close').focus();
        collectPayment(dialog, state, sessionId);
    }

    function labelFor(key) {
        var name = rowFor(key) && rowFor(key).querySelector('.nm');
        var text = name && Array.prototype.find.call(name.childNodes, function (node) {
            return node.nodeType === Node.TEXT_NODE;
        });

        return (text && text.textContent.trim()) || 'extension';
    }

    function installBought(dialog, keys, index, failures) {
        var key = keys[index];
        var options = {
            data: { product: key },
            error: function () {
                installFailed(dialog, keys, index, failures);
            },
        };

        if (index < keys.length - 1) {
            options.handleRedirectResponse = function () {
                installBought(dialog, keys, index + 1, 0);
            };
        }

        setStatus(dialog, 'Installing ' + labelFor(key) + ' (' + (index + 1) + ' of ' + keys.length + '). This can take a few minutes. Don\'t close this page.');

        window.jQuery(dialog).request('onInstall', options).done(function (data) {
            if (!(data && data.X_IGNITER_REDIRECT)) {
                installFailed(dialog, keys, index, failures);
            }
        });
    }

    function installFailed(dialog, keys, index, failures) {
        if (failures < installRetries) {
            setTimeout(function () {
                installBought(dialog, keys, index, failures + 1);
            }, installRetryMs);

            return;
        }

        paymentState(dialog).installing = false;
        setStatus(dialog, '');
        payNode(dialog, 'error').textContent = labelFor(keys[index]) + ' couldn\'t be installed from here. Close this window and press Install on its row.';
        showActions(dialog, false, false);
        payNode(dialog, 'close').focus();
    }

    function startInstall(dialog) {
        var state = paymentState(dialog);

        state.installing = true;
        payNode(dialog, 'error').textContent = '';
        showActions(dialog, true, true);
        installBought(dialog, state.installKeys, 0, 0);
    }

    function showPaymentLines(dialog, payment) {
        var list = payNode(dialog, 'lines');

        each(Array.isArray(payment.lines) ? payment.lines : [], function (line) {
            list.appendChild(make('li', '', String(line)));
        });

        if (typeof payment.termsUrl === 'string' && termsPattern.test(payment.termsUrl)) {
            var item = make('li');
            var link = make('a', '', 'Licence Terms');

            link.href = payment.termsUrl;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            item.appendChild(link);
            list.appendChild(item);
        }

        list.hidden = false;
    }

    function mountCheckout(dialog, state, payment) {
        var run = state.run;

        loadStripe().then(function (Stripe) {
            if (run !== state.run) {
                return null;
            }

            return Stripe(payment.publishable_key).initEmbeddedCheckout({
                fetchClientSecret: function () {
                    return Promise.resolve(payment.client_secret);
                },
                onComplete: function () {
                    paymentComplete(dialog, payment.session_id);
                },
            });
        }).then(function (checkout) {
            if (!checkout) {
                return;
            }

            if (run !== state.run) {
                checkout.destroy();

                return;
            }

            state.checkout = checkout;
            checkout.mount(payNode(dialog, 'mount'));
            setStatus(dialog, '');
        }).catch(function () {
            if (run === state.run) {
                failPayment(dialog, paymentFailedMessage);
            }
        });
    }

    function paymentStarted(dialog, state, payment) {
        if (!payment || payment.ok !== true) {
            failPayment(dialog, payment && typeof payment.message === 'string' && payment.message !== '' ? payment.message : paymentFailedMessage);

            return;
        }

        showPaymentLines(dialog, payment);
        mountCheckout(dialog, state, payment);
    }

    function startPayment(dialog) {
        var state = resetPayment(dialog);
        var run = state.run;
        var picked = dialog.querySelector('[data-pay-choice]:checked');
        var payload = { product: dialog.getAttribute('data-pay-window') };

        if (picked) {
            payload.choice = picked.value;
        }

        if (!window.jQuery) {
            failPayment(dialog, paymentFailedMessage);

            return;
        }

        state.active = true;
        syncContinue(dialog);
        setStatus(dialog, 'Opening the payment form...');

        window.jQuery(dialog).request('onStartPayment', {
            data: payload,
            success: function (data) {
                if (run === state.run) {
                    paymentStarted(dialog, state, data && data.payment);
                }
            },
            error: function (jqXHR) {
                if (run !== state.run) {
                    return;
                }

                if (showFlash(jqXHR)) {
                    dialog.close();
                } else {
                    failPayment(dialog, paymentFailedMessage);
                }
            },
        });
    }

    function openPayment(key) {
        var dialog = document.getElementById('connector-pay-' + key);

        if (dialog && typeof dialog.showModal === 'function') {
            dialog.showModal();

            if (!dialog.querySelector('[data-pay-choice]')) {
                startPayment(dialog);
            }
        }
    }

    document.addEventListener('click', function (event) {
        var target = event.target;

        if (!(target instanceof Element)) {
            return;
        }

        var toggle = target.closest(scope + '[data-connector-menu]');
        var tab = target.closest(scope + '[data-connector-tab]');
        var details = target.closest(scope + '[data-connector-details]');
        var pay = target.closest(scope + '[data-connector-pay]');
        var proceed = target.closest(scope + '[data-connector-pay-continue]:not(:disabled)');
        var install = target.closest(scope + '[data-pay-install]:not(:disabled)');
        var secret = target.closest(scope + '.pay-keyval');
        var ask = target.closest(scope + '[data-connector-confirm]');
        var cancel = target.closest(scope + '[data-connector-cancel]');
        var run = target.closest(scope + '[data-connector-action]');
        var copy = target.closest(scope + '[data-connector-copy]');
        var dismiss = target.closest(scope + '[data-connector-dismiss]');
        var close = target.closest(scope + '[data-connector-close]');

        if (toggle) {
            var opening = toggle.getAttribute('aria-expanded') !== 'true';

            closeMenus(toggle);
            setMenu(toggle, opening);
        } else if (tab) {
            closeMenus(null);
            showTab(tab);
        } else if (details) {
            closeMenus(null);
            openDetails(details.getAttribute('data-connector-details'));
        } else if (pay) {
            closeMenus(null);
            openPayment(pay.getAttribute('data-connector-pay'));
        } else if (proceed) {
            startPayment(proceed.closest('dialog'));
        } else if (install) {
            startInstall(install.closest('dialog'));
        } else if (secret) {
            selectText(secret);
        } else if (ask) {
            openConfirm(ask);
        } else if (cancel) {
            cancelConfirm(cancel);
        } else if (run) {
            runAction(run);
        } else if (copy) {
            copyCommands(copy);
        } else if (dismiss) {
            dismiss.closest('.fail').remove();
        } else if (close) {
            close.closest('dialog').close();
        } else if (target.matches(scope + 'dialog')) {
            target.close();
        } else if (!target.closest(scope + '.menu')) {
            closeMenus(null);
        }
    });

    document.addEventListener('keydown', function (event) {
        var open = event.key === 'Escape' ? document.querySelector(scope + '[data-connector-menu][aria-expanded="true"]') : null;

        if (open) {
            setMenu(open, false);
            open.focus();
        }
    });

    document.addEventListener('change', function (event) {
        var choice = event.target instanceof Element ? event.target.closest(scope + '[data-pay-choice]') : null;

        if (choice) {
            resetPayment(choice.closest('dialog'));
        }
    });

    document.addEventListener('cancel', function (event) {
        if (event.target instanceof Element && event.target.hasAttribute('data-pay-window') && paymentState(event.target).installing) {
            event.preventDefault();
        }
    }, true);

    document.addEventListener('close', function (event) {
        if (!(event.target instanceof Element) || !event.target.hasAttribute('data-pay-window')) {
            return;
        }

        var state = paymentState(event.target);
        var reload = state.paid;

        if (state.installing) {
            event.target.showModal();

            return;
        }

        resetPayment(event.target);

        if (reload) {
            window.location.reload();
        }
    }, true);

    document.addEventListener('error', function (event) {
        var shots = event.target instanceof HTMLImageElement ? event.target.closest(scope + '.shots') : null;

        if (shots) {
            event.target.remove();

            if (!shots.querySelector('img')) {
                shots.remove();
            }
        }
    }, true);
})();
