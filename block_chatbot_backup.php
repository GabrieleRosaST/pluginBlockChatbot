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
        $this->title = get_string('pluginname', 'block_chatbot');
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
        </style>';

        global $USER, $DB, $COURSE;

        // --- DEBUG LOG INIZIALE ---
        $debug_log = "<pre style='font-size:11px; background: #e8f4fd; border: 1px solid #0073aa; padding:8px; margin:5px 0; max-width:100%; overflow:auto'>";
        $debug_log .= "=== DEBUG CHATBOT BLOCK ===\n";
        $debug_log .= "User ID: " . $USER->id . "\n";
        $debug_log .= "User Name: " . $USER->firstname . " " . $USER->lastname . "\n";
        $debug_log .= "User Email: " . $USER->email . "\n";
        $debug_log .= "Course ID: " . $COURSE->id . "\n";
        $debug_log .= "Course Name: " . $COURSE->fullname . "\n";
        $debug_log .= "Current Time: " . date('Y-m-d H:i:s') . "\n\n";

        // Verifica se le tabelle esistono
        $table_chatbot = 'block_configuratore_chatbot';
        $table_argomenti = 'block_configuratore_argomenti';
        
        try {
            $debug_log .= "Controllo esistenza tabella '$table_chatbot':\n";
            $table_exists = $DB->get_manager()->table_exists($table_chatbot);
            $debug_log .= "Tabella esiste: " . ($table_exists ? "SÌ" : "NO") . "\n";
            
            if ($table_exists) {
                $count = $DB->count_records($table_chatbot);
                $debug_log .= "Numero totale record in tabella: $count\n";
                
                $user_count = $DB->count_records($table_chatbot, ['userid' => $USER->id]);
                $debug_log .= "Record per questo utente: $user_count\n";
                
                $course_count = $DB->count_records($table_chatbot, ['userid' => $USER->id, 'courseid' => $COURSE->id]);
                $debug_log .= "Record per questo utente in questo corso: $course_count\n";
            }
            $debug_log .= "\n";
        } catch (Exception $e) {
            $debug_log .= "ERRORE nel controllo tabella: " . $e->getMessage() . "\n\n";
        }

        // Prendi i chatbot per questo utente E corso specifico
        $debug_log .= "Tentativo recupero chatbot per utente {$USER->id} e corso {$COURSE->id}...\n";
        try {
            $chatbots = $this->get_chatbots_for_user_and_course($USER->id, $COURSE->id);
            $debug_log .= "Chatbot trovati: " . count($chatbots) . "\n";
        } catch (Exception $e) {
            $debug_log .= "ERRORE nel recupero chatbot: " . $e->getMessage() . "\n";
            $chatbots = [];
        }
        
        // Per ciascun chatbot, prendi anche gli argomenti
        $all = [];
        foreach ($chatbots as $cb) {
            $debug_log .= "Elaborazione chatbot ID: " . $cb->id . "\n";
            try {
                $argomenti = $this->get_argomenti_for_chatbot($cb->id);
                $debug_log .= "  Argomenti trovati: " . count($argomenti) . "\n";
                $all[] = [
                    'chatbot'   => (array)$cb,
                    'argomenti' => $argomenti,
                ];
            } catch (Exception $e) {
                $debug_log .= "  ERRORE nel recupero argomenti: " . $e->getMessage() . "\n";
            }
        }
        $debug_log .= "</pre>";

        // --- LOG BEN FORMATTATO ---
        $log = "<pre style='font-size:12px; background: #f4f4f4; border: 1px solid #bbb; padding:10px; max-width:100%; overflow:auto'>";
        $log .= "CHATBOT & ARGOMENTI TROVATI (utente $USER->id, corso {$COURSE->id}):\n\n";
        foreach ($all as $i => $bundle) {
            $log .= "Chatbot #".($i + 1)." [id: ".$bundle['chatbot']['id']."]\n";
            foreach ($bundle['chatbot'] as $k => $v) {
                $log .= "  $k: $v\n";
            }
            $log .= "  Argomenti:\n";
            if (empty($bundle['argomenti'])) {
                $log .= "    Nessun argomento\n";
            } else {
                foreach ($bundle['argomenti'] as $a) {
                    $log .= "    - [id: {$a->id}] Titolo: {$a->titolo} (giorno: {$a->giorno})\n";
                }
            }
            $log .= "\n";
        }
        $log .= "</pre>";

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
        
        $debug_assets = "<pre style='font-size:11px; background: #fff3cd; border: 1px solid #ffc107; padding:8px; margin:5px 0;'>";
        $debug_assets .= "=== ASSET FILES ===\n";
        $debug_assets .= "JS File: " . ($main_js ? $main_js : "NON TROVATO") . "\n";
        $debug_assets .= "CSS File: " . ($main_css ? $main_css : "NON TROVATO") . "\n";
        $debug_assets .= "</pre>";

        $this->content->text = $css . $debug_log . $debug_assets . '<div id="root" style="min-height:300px;">Caricamento Chatbot...</div>';

        // Inizializzazione AMD solo se abbiamo i file
        if ($main_js && $main_css) {
            $this->page->requires->js_call_amd('block_chatbot/init', 'initReactApp', [
                'rootId'      => 'root',
                'mainJs'      => $main_js,
                'mainCss'     => $main_css,
                'chatbotInfo' => $all
            ]);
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
