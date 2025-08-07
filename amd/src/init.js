/**
 * Block Chatbot AMD module
 * Inizializza l'app React per il blocco chatbot
 */

define(['jquery'], function ($) {

    return {
        initReactApp: function (params) {
            console.log('🚀 AMD Module: Inizializzazione React App...');
            console.log('📊 Parametri ricevuti:', params);
            console.log('📊 Tipo parametri:', typeof params);
            console.log('📊 Keys parametri:', Object.keys(params || {}));

            // Gestisce se params è una stringa (errore) o oggetto
            if (typeof params === 'string') {
                console.error('❌ Parametri ricevuti come stringa invece di oggetto!', params);
                $('#' + params).html('<p style="color: red;">Errore: parametri AMD non validi</p>');
                return;
            }

            const rootId = params.rootId || 'root';
            const mainJs = params.mainJs;
            const mainCss = params.mainCss;
            const chatbotInfo = params.chatbotInfo || [];
            const userId = params.userId || M.cfg.userid;
            const courseId = params.courseId || M.cfg.courseid;
            const userName = params.userName || 'Unknown User';
            const courseName = params.courseName || 'Unknown Course';

            console.log('🔍 rootId:', rootId);
            console.log('🔍 mainJs:', mainJs);
            console.log('🔍 mainCss:', mainCss);
            console.log('🔍 chatbotInfo:', chatbotInfo);
            console.log('🔍 userId:', userId);
            console.log('🔍 courseId:', courseId);

            if (!mainJs || !mainCss) {
                console.error('❌ File JS o CSS mancanti!');
                console.error('mainJs presente:', !!mainJs, 'mainCss presente:', !!mainCss);
                $('#' + rootId).html('<p style="color: red;">Errore: file React mancanti<br>JS: ' + (mainJs || 'MANCANTE') + '<br>CSS: ' + (mainCss || 'MANCANTE') + '</p>');
                return;
            }

            // Carica CSS
            const cssPath = M.cfg.wwwroot + '/blocks/chatbot/client_app/assets/static/css/' + mainCss;
            $('<link>')
                .attr('rel', 'stylesheet')
                .attr('href', cssPath)
                .appendTo('head');

            console.log('✅ CSS caricato:', cssPath);

            // Imposta variabili globali per React
            window.MOODLE_CHATBOT_INFO = chatbotInfo;
            window.MOODLE_CHATBOT_ROOT_ID = rootId;
            window.MOODLE_USER_ID = userId;
            window.MOODLE_COURSE_ID = courseId;
            window.MOODLE_USER_NAME = userName;
            window.MOODLE_COURSE_NAME = courseName;

            // Carica il JS React
            const jsPath = M.cfg.wwwroot + '/blocks/chatbot/client_app/assets/static/js/' + mainJs;

            // Funzione per inizializzare React dopo il caricamento
            const initReactAfterLoad = function () {
                console.log('🎯 Tentativo di inizializzazione React...');

                // Prova diverse funzioni per montare React
                if (window.initMoodleChatbot) {
                    console.log('✅ Chiamo window.initMoodleChatbot');
                    window.initMoodleChatbot({
                        userId: userId,
                        courseId: courseId,
                        userName: userName,
                        courseName: courseName,
                        chatbotInfo: chatbotInfo
                    });
                } else if (window.renderChatbotApp) {
                    console.log('✅ Chiamo window.renderChatbotApp');
                    window.renderChatbotApp({
                        rootId: rootId,
                        userId: userId,
                        courseId: courseId,
                        userName: userName,
                        courseName: courseName,
                        chatbotInfo: chatbotInfo
                    });
                } else {
                    console.warn('⚠️ Nessuna funzione React trovata, riprovo...');
                    setTimeout(initReactAfterLoad, 500);
                }
            };

            // Carica il JS in modo dinamico
            const script = document.createElement('script');
            script.src = jsPath;
            script.onload = function () {
                console.log('✅ JS React caricato:', jsPath);
                // Aspetta un momento per permettere a React di registrarsi
                setTimeout(initReactAfterLoad, 100);
            };
            script.onerror = function () {
                console.error('❌ Errore caricamento JS:', jsPath);
                $('#' + rootId).html('<p style="color: red;">Errore caricamento React</p>');
            };

            document.head.appendChild(script);

            // Verifica se React si è montato dopo qualche secondo
            setTimeout(function () {
                const element = document.getElementById(rootId);
                if (element && element.innerHTML.includes('Caricamento Chatbot')) {
                    console.warn('⚠️ React NON si è montato! Forzo reinizializzazione...');
                    initReactAfterLoad();
                } else {
                    console.log('✅ React sembra montato correttamente');
                }
            }, 3000);
        }
    };
});
