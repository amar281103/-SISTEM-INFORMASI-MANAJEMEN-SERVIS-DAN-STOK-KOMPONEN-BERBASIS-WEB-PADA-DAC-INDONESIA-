(function() {
        const panel = document.getElementById('sera-panel');
        const launcher = document.getElementById('sera-launcher');
        const closeButton = document.getElementById('sera-close');
        const restartButton = document.getElementById('sera-restart');
        const soundButton = document.getElementById('sera-sound');
        const form = document.getElementById('sera-form');
        const input = document.getElementById('sera-input');
        const sendButton = document.getElementById('sera-send');
        const messages = document.getElementById('sera-messages');
        const suggestions = document.querySelector('.sera-suggestions');
        const greeting = 'Halo! Saya Maryam, asisten pengelolaan servis Anda. Saya bisa membantu cek ringkasan data, unit, komponen, dan pengembalian.';
        const storageKey = 'maryam-chat-state';
        let suaraAktif = 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window;
        let activeRequest = null;

        function simpanStatus() {
            const riwayat = Array.from(messages.children)
                .filter(function(message) {
                    return !message.classList.contains('sera-message-waiting');
                })
                .slice(-100)
                .map(function(message) {
                    return {
                        sender: message.classList.contains('sera-message-user') ? 'user' : 'bot',
                        text: message.childNodes[0] ? message.childNodes[0].textContent : '',
                        actions: Array.from(message.querySelectorAll('.sera-actions a')).map(function(link) {
                            return { label: link.textContent, url: link.getAttribute('href') };
                        })
                    };
                });

            try {
                sessionStorage.setItem(storageKey, JSON.stringify({
                    open: !panel.hidden,
                    sound: suaraAktif,
                    input: input.value,
                    messages: riwayat
                }));
            } catch (error) {
                console.error('Status chatbot Maryam tidak dapat disimpan.', error);
            }
        }

        function pulihkanStatus() {
            try {
                const tersimpan = sessionStorage.getItem(storageKey);
                if (!tersimpan) return;

                const status = JSON.parse(tersimpan);
                if (typeof status.sound === 'boolean') {
                    suaraAktif = status.sound && 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window;
                }
                if (typeof status.input === 'string') {
                    input.value = status.input;
                }
                if (Array.isArray(status.messages) && status.messages.length > 0) {
                    messages.replaceChildren();
                    status.messages.slice(-100).forEach(function(item) {
                        if (!item || typeof item.text !== 'string' || !['user', 'bot'].includes(item.sender)) return;
                        const actions = Array.isArray(item.actions)
                            ? item.actions.filter(function(action) {
                                return action
                                    && typeof action.label === 'string'
                                    && typeof action.url === 'string'
                                    && !/^(?:[a-z][a-z0-9+.-]*:|\/\/)/i.test(action.url);
                            })
                            : [];
                        addMessage(item.text, item.sender, actions, false);
                    });
                }
                setOpen(status.open === true, false);
            } catch (error) {
                console.error('Status chatbot Maryam tidak dapat dipulihkan.', error);
            }
        }

        function perbaruiTombolSuara() {
            const tersedia = 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window;
            soundButton.disabled = !tersedia;
            soundButton.setAttribute('aria-pressed', String(suaraAktif));
            soundButton.setAttribute('aria-label', suaraAktif ? 'Matikan suara Maryam' : 'Nyalakan suara Maryam');
            soundButton.title = tersedia
                ? (suaraAktif ? 'Matikan suara Maryam' : 'Nyalakan suara Maryam')
                : 'Browser ini tidak mendukung suara';
        }

        function bicara(teks) {
            if (!suaraAktif || !('speechSynthesis' in window) || !('SpeechSynthesisUtterance' in window)) return;

            window.speechSynthesis.cancel();
            const ucapan = new SpeechSynthesisUtterance(teks);
            ucapan.lang = 'id-ID';
            ucapan.rate = 1;
            ucapan.pitch = 1;
            window.speechSynthesis.speak(ucapan);
        }

        function setOpen(isOpen, simpan = true) {
            panel.hidden = !isOpen;
            launcher.hidden = isOpen;
            launcher.setAttribute('aria-expanded', String(isOpen));
            if (simpan) simpanStatus();
            if (isOpen) {
                if (simpan) bicara(greeting);
                if (simpan) input.focus();
            } else if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }
        }

        function addMessage(text, sender, actions, simpan = true) {
            const message = document.createElement('div');
            message.className = 'sera-message sera-message-' + sender;
            message.textContent = text;

            if (Array.isArray(actions) && actions.length) {
                const actionList = document.createElement('div');
                actionList.className = 'sera-actions';
                actions.forEach(function(action) {
                    const link = document.createElement('a');
                    link.href = action.url;
                    link.textContent = action.label;
                    actionList.appendChild(link);
                });
                message.appendChild(actionList);
            }

            messages.appendChild(message);
            messages.scrollTop = messages.scrollHeight;
            if (simpan) simpanStatus();
            return message;
        }

        function mulaiUlangPercakapan() {
            if (activeRequest) {
                activeRequest.abort();
                activeRequest = null;
            }
            sendButton.disabled = false;
            input.value = '';
            messages.replaceChildren();
            addMessage(
                'Halo! Saya Maryam, asisten pengelolaan servis Anda. Saya bisa membantu melihat ringkasan data dan menunjukkan cara menggunakan aplikasi. Ada yang bisa saya bantu?',
                'bot',
                [],
                false
            );
            simpanStatus();
            if ('speechSynthesis' in window) window.speechSynthesis.cancel();
            input.focus();
        }

        async function sendMessage(text) {
            const question = text.trim();
            if (!question || sendButton.disabled) return;

            const request = new AbortController();
            activeRequest = request;
            addMessage(question, 'user');
            input.value = '';
            sendButton.disabled = true;
            const waiting = addMessage('Maryam sedang menyiapkan jawaban...', 'bot');
            waiting.classList.add('sera-message-waiting');

            try {
                const response = await fetch(form.dataset.apiUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify({ message: question }),
                    signal: request.signal
                });
                const result = await response.json();
                if (request.signal.aborted) return;
                if (!response.ok || typeof result.answer !== 'string') {
                    throw new Error(result.error || 'Jawaban tidak dapat dimuat.');
                }
                waiting.remove();
                addMessage(result.answer, 'bot', result.actions);
                bicara(result.answer);
            } catch (error) {
                if (error.name === 'AbortError') return;
                waiting.textContent = error.message || 'Maaf, Maryam tidak dapat terhubung. Coba lagi sebentar.';
                waiting.classList.remove('sera-message-waiting');
                simpanStatus();
            } finally {
                if (activeRequest === request) {
                    activeRequest = null;
                    sendButton.disabled = false;
                    input.focus();
                }
            }
        }

        form.addEventListener('submit', function(event) {
            event.preventDefault();
            sendMessage(input.value);
        });

        suggestions.querySelectorAll('.sera-suggestion').forEach(function(button) {
            button.addEventListener('click', function() {
                sendMessage(button.textContent);
            });
        });

        closeButton.addEventListener('click', function() {
            setOpen(false);
            launcher.focus();
        });
        restartButton.addEventListener('click', mulaiUlangPercakapan);
        launcher.addEventListener('click', function() {
            setOpen(true);
        });
        soundButton.addEventListener('click', function() {
            suaraAktif = !suaraAktif;
            perbaruiTombolSuara();
            simpanStatus();
            if (suaraAktif) {
                bicara(greeting);
            } else if ('speechSynthesis' in window) {
                window.speechSynthesis.cancel();
            }
        });
        input.addEventListener('input', simpanStatus);
        perbaruiTombolSuara();
        pulihkanStatus();
        perbaruiTombolSuara();
    })();
