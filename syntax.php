<?php
/**
 * @license    GPL (http://www.gnu.org/licenses/gpl.html)
 * @author     Hans-Juergen Schuemmer
 *
 */

if(!defined('DOKU_INC')) die();

//if (!defined('DOKU_LF')) define('DOKU_LF', "\n");
//if (!defined('DOKU_TAB')) define('DOKU_TAB', "\t");
if (!defined('DOKU_PLUGIN')) define('DOKU_PLUGIN',DOKU_INC.'lib/plugins/');

require_once DOKU_PLUGIN.'syntax.php';

class syntax_plugin_instructions extends DokuWiki_Syntax_Plugin {

	function getType() {
		return 'substition';
	}

	function getSort() {
		return 16;
	}

	function connectTo($mode) {
		$this->Lexer->addSpecialPattern('~~INSTR~~.*?~~END~~',$mode,'plugin_instructions');   // Syntax funktioniert zusammen mit Plugin CKGEdit
		$this->Lexer->addSpecialPattern('{{INSTR<.*?}}',$mode,'plugin_instructions');         // veraltet wegen CKGEdit
	}

	function handle($match, $state, $pos, Doku_Handler $handler){

		// Aktuelle Hauptseite ermitteln
		global $ID, $INFO;

		// ID der tatsächlich angezeigten Hauptseite
		$page_id = $INFO['id'] ?? $ID;

		// Vollständige ID der Hauptseite
		$id_long = $page_id;

		// Seitenname ohne Namensraum
		$pg_curr = noNS($page_id);
		$id_curr = noNS($page_id);

		// Vollständiger Namensraum der Hauptseite
		$ns_long = getNS($page_id);

		// Letzter Bestandteil des Namensraums
		$ns_curr = noNS($ns_long);

		// Hauptnamensraum
		$ns_main = $ns_long;

		// URLs
		$urldoku = DOKU_URL;
		$urlpage = wl($page_id, '', true);

// echo "ID :", $ID, "<br />";
// echo "INFO['id'] :", $INFO['id'], "<br />";
// echo "INFO['namespace'] :", $INFO['namespace'], "<br />";
// echo "ns_long :", $ns_long, "<br />";
// echo "ns_curr :", $ns_curr, "<br />";
// echo "ns_main :", $ns_main, "<br />";

		// Eingabe-Wert verarbeiten
		$match = str_replace("{{INSTR<", '', $match);
		$match = str_replace("}}", '', $match);
		$match = str_replace("~~INSTR~~", '', $match);
		$match = str_replace("~~END~~", '', $match);

		// Typ des Templates auslesen
		if (substr_count($match,"~~") > 0) {
			list($typ) = explode('~~',$match);
		} else {
			list($typ) = explode('>',$match);
		}
		$typ = strtolower($typ);

		// Zeilenumbruch verarbeiten:
		$match = str_replace(array("|+"), '<br>', $match);

		// Steuerzeichen im Wiki-Code verarbeiten:
		//zwei hintereinanderfolgende Leerzeichen sollen als Einrückung ausgegeben werden:
		$match = str_replace(array("  "), '&nbsp; &nbsp;', $match);
		// Kursivschrift:
		while (strpos($match, '//') !== false) {
			$match = preg_replace('/\/\//', '<i>', $match, 1); 
			$match = preg_replace('/\/\//', '</i>', $match, 1); 
		};
		// Fettschrift:
		while (strpos($match, '**') !== false) {
			$match = preg_replace('/\*\*/', '<b>', $match, 1); 
			$match = preg_replace('/\*\*/', '</b>', $match, 1); 
		};
		// Codetext:
		while (strpos($match, "''") !== false) {
			$match = preg_replace("/''/", '<code>', $match, 1); 
			$match = preg_replace("/''/", '</code>', $match, 1); 
		};
		// Verarbeitung Wiki-Links:
		while (strpos($match, '[[') !== false) {
			$s1 = strpos($match, '[[') + 2;
			$s2 = strpos($match, ']]');
			$title = substr($match, $s1, $s2-$s1);
			$s3 = strpos($title, '|') + 1;
			$l3 = strlen($title);
			$title = substr($title, $s3, $l3);
			$content = substr($match, $s1, $s3-1);
			$match = str_replace("|".$title, "", $match); 
			$match = preg_replace('/\[\[/', '<a href="'.DOKU_BASE.'/doku.php?id=', $match, 1); 
			$match = preg_replace('/\]\]/', '">'.$title.'</a>', $match, 1); 
		};


		// Parameter aufspalten:
		$param = explode('|-',$match);

		$datei='tpl/'.$typ.'/html.txt';
		$zeilen = file($datei,true);

		for($i=1; $i<count($zeilen); $i++) {
			list($p, $z) = explode('-',$zeilen[$i]);
			$z = (int)$z;
			if ($p == "param") {
				// HTML-Zeile enthält Platzhalter für Parameter
				$tpz = trim($param[$z]);
				$var = $var.$tpz;
			}
			else {
				// HTML-Zeile enthält Code
				$z_trim = trim($zeilen[$i]);
				if ((($z_trim == "<br>") or ($z_trim == "<br />")) and ($tpz == "")) {
					// falls zuvor kein Parameter übergeben wurde, den ersten nachfolgenden Zeilenumbruch unterdrücken
					$tpz = "leer";
				}
				else {
					$var = $var.$z_trim;
				}
			}
		}

		// Übergabe-Wert für Renderer:
		return $var;
	}


	function render($mode, Doku_Renderer $renderer, $data) {

		if ($mode !== 'xhtml') {
			return false;
		}

		global $ID, $INFO;

		// Cache für dynamische Platzhalter deaktivieren
		$renderer->info['cache'] = false;

		// Seite, in der instructions aufgerufen wird
		$source_id = $ID;

		// Aktuell angezeigte Hauptseite
		$main_id = $INFO['id'] ?? $ID;

		// @PAGE@ - Seitenname der Hauptseite
		$pg_curr = noNS($main_id);

		// @ID@ - Vollständige ID der Hauptseite
		$id_curr = $main_id;

		// @NS@ - Namensraum der aufrufenden Seite
		$ns_long = getNS($source_id);

		// @CURNS@ - Letzter Teil dieses Namensraums
		$ns_curr = noNS($ns_long);

		// @NSMAIN@ - Namensraum der Hauptseite
		$ns_main = getNS($main_id);

		// URLs
		$urldoku = DOKU_URL;
		$urlpage = wl($main_id, '', true);

		// Platzhalter ersetzen
		$data = str_replace(
			[
				'@PAGE@',
				'@ID@',
				'@NS@',
				'@CURNS@',
				'@NSMAIN@',
				'@URL_DOKU@',
				'@URL_PAGE@'
			],
			[
				$pg_curr,
				$id_curr,
				$ns_long,
				$ns_curr,
				$ns_main,
				$urldoku,
				$urlpage
			],
			$data
		);

		$renderer->doc .= $data;

		return true;
	}

}
?>
