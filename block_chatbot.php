<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

class block_chatbot extends block_base {

    public function init() {
        $this->title = ''; // Titolo vuoto per nascondere l'header
    }

    // Permessi applicabili sui blocchi
    public function applicable_formats() {
        return [
            'course'      => true,
            'course-view' => true,
            'my'          => true,
            'site'        => true,
        ];
    }

    public function get_content() {
        if ($this->content !== null) {
            return $this->content;
        }

        $this->content = new stdClass();

        // CSS per il chatbot block
        $css = '<style>
        .block_chatbot {
            box-shadow: none !important;
            border: none !important;
        }
        .block_chatbot .card {
            box-shadow: none !important;
            border: none !important;
        }
        .block_chatbot .card-body {
            box-shadow: none !important;
            border: none !important;
        }
        .block_chatbot .card-header,
        .block_chatbot .header {
            display: none !important;
        }
        </style>';

        global $USER, $DB, $COURSE;

        // --- GESTIONE ASSET E AMD ---
        $rootdivid = 'chatbot-react-root';

        // Individua il file JS e CSS buildati
        $asset_dir_js = __DIR__ . '/client_app/assets/static/js/';
        $asset_dir_css = __DIR__ . '/client_app/assets/static/css/';
        
        $main_js = null;
        $main_css = null;
        
        if (is_dir($asset_dir_js)) {
            $files = scandir($asset_dir_js);
            foreach ($files as $file) {
                if (strpos($file, 'main.') === 0 && substr($file, -3) === '.js') {
                    $main_js = $file;
                    break;
                }
            }
        }
        
        if (is_dir($asset_dir_css)) {
            $files = scandir($asset_dir_css);
            foreach ($files as $file) {
                if (strpos($file, 'main.') === 0 && substr($file, -4) === '.css') {
                    $main_css = $file;
                    break;
                }
            }
        }
        
        $this->content->text = $css . '<div id="' . $rootdivid . '" style="min-height:70px;">Caricamento Chatbot...</div>';

        $courseid = $this->page->course->id ?? null;
        if (!$courseid) {
            $this->content->text = 'Block non visualizzato in un corso.';
            return $this->content;
        }


        // Recupera il chatbot associato a questo utente e corso
        $chatbot = $DB->get_record('local_configuratore_chatbot', [
            'userid' => $USER->id,
            'courseid' => $courseid
        ]);
 
        if (!$chatbot) {
            $this->content->text = 'Nessun chatbot associato a questo corso per questo utente.';
            return $this->content;
        }
 
        // Prendi gli argomenti
        $argomenti = $this->get_argomenti_for_chatbot($chatbot->id);

        $amd_params = [
            'rootId'      => 'chatbot-react-root',
            'mainJs'      => $main_js,
            'mainCss'     => $main_css,
            'userId'      => $USER->id,
            'courseId'    => $COURSE->id,
            'userName'    => $USER->firstname . ' ' . $USER->lastname,
            'courseName'  => $COURSE->fullname,
            'chatbotInfo' => [
            'chatbot'   => (array)$chatbot,
            'argomenti' => array_map(fn($a) => (array)$a, $argomenti)
            ],
        ];

        // Inizializzazione AMD solo se abbiamo i file
        if ($main_js && $main_css) {
            // Moodle AMD richiede i parametri come array di argomenti
            $this->page->requires->js_call_amd('block_chatbot/init', 'initReactApp', [$amd_params]);
        } else {
            $this->content->text .= "<p style='color:red; font-weight:bold;'>❌ AMD NON caricato: file JS o CSS mancanti!</p>";
        }

        $this->content->footer = '';
        return $this->content;
    }

    private function get_chatbots_for_user_and_course($userid, $courseid) {
        global $DB;

        // Query: prende chatbot per questo utente E per questo corso specifico
        $fields = 'id, userid, courseid, nomechatbot, corsochatbot, descrizionechatbot, istruzionichatbot, datainizio, datafine';
        $table = 'block_configuratore_chatbot';

        // Filtra per userid E courseid
        $conditions = ['userid' => $userid, 'courseid' => $courseid];
        $records = $DB->get_records($table, $conditions, '', $fields);
        return array_values($records);
    }

    private function get_chatbots_for_user($userid) {
        global $DB;

        // Query: prende tutte le info (tranne i timecreated/timemodified) dalla tabella chatbot per questo userid
        $fields = 'id, userid, courseid, nomechatbot, corsochatbot, descrizionechatbot, istruzionichatbot, datainizio, datafine';
        $table = 'block_configuratore_chatbot';

        // Prendi TUTTI i chatbot per quell'utente
        $records = $DB->get_records($table, ['userid' => $userid], '', $fields);
        return array_values($records);
    }

    private function get_argomenti_for_chatbot($chatbotid) {
        global $DB;
        $fields = 'id, chatbotid, titolo, giorno';
        $table = 'block_configuratore_argomenti';

        // Trova tutti gli argomenti collegati al chatbot specificato
        $records = $DB->get_records($table, ['chatbotid' => $chatbotid], '', $fields);
        return array_values($records);
    }

    public function has_config() {
        return false; // oppure true se aggiungi una pagina di configurazione
    }
}
