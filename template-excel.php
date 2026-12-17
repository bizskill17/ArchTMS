<?php
if (!defined('ABSPATH')) exit;

/** Build a minimal, standards-compliant, uncompressed ZIP (no ZipArchive extension required). */
function afms_excel_zip($files) {
    $local = ''; $central = ''; $offset = 0;
    foreach ($files as $name => $data) {
        $len = strlen($data); $nl = strlen($name); $crc = crc32($data);
        $local_record = pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, 0, 33, $crc, $len, $len, $nl, 0).$name.$data;
        $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, 0, 33, $crc, $len, $len, $nl, 0, 0, 0, 0, 0, $offset).$name;
        $local .= $local_record; $offset += strlen($local_record);
    }
    $count = count($files);
    return $local.$central.pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, strlen($central), $offset, 0);
}

/** Use inline strings, never formulas, including for strings starting with =, +, - or @. */
function afms_excel_cell($ref, $value, $header = false) {
    // ENT_DISALLOWED replaces characters prohibited in XML 1.0; ENT_SUBSTITUTE handles invalid UTF-8.
    $value = htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES | ENT_DISALLOWED | ENT_SUBSTITUTE, 'UTF-8');
    return '<c r="'.$ref.'" t="inlineStr"'.($header?' s="1"':'').'><is><t xml:space="preserve">'.$value.'</t></is></c>';
}

function afms_template_workbook($structure, $users, $flow = false) {
    $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    $package = 'http://schemas.openxmlformats.org/package/2006/relationships';
    $headers = $flow ? ['Milestone','Task','Assignee','Due Date','Status','Updated','Remarks'] : ['Milestone','Task','Assignee'];
    $lastColumn = $flow ? 'G' : 'C';$rows='<row r="1">';
    foreach($headers as $i=>$header)$rows.=afms_excel_cell(chr(65+$i).'1',$header,true);
    $rows.='</row>';$n = 1;
    foreach ($structure as $milestone) {
        foreach ($milestone['steps'] ?? [] as $task) {
            ++$n;$values=[$milestone['name']??'',$task['name']??'',$users[(int)($task['assignee']??0)]??''];
            if($flow){$due=$task['due']??'';$values[]=afms_valid_due($due)?date('d/m/Y',strtotime($due)):'';$values[]=$task['status']??'';$values[]=afms_last_update($task);$values[]=$task['remarks']??'';}
            $rows.='<row r="'.$n.'">';foreach($values as $i=>$value)$rows.=afms_excel_cell(chr(65+$i).$n,$value);$rows.='</row>';
        }
    }
    $files = [
        '[Content_Types].xml' => $xml.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>',
        '_rels/.rels' => $xml.'<Relationships xmlns="'.$package.'"><Relationship Id="rId1" Type="'.$rel.'/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml' => $xml.'<workbook xmlns="'.$ns.'" xmlns:r="'.$rel.'"><sheets><sheet name="'.($flow?'Project Milestones':'Project Template').'" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => $xml.'<Relationships xmlns="'.$package.'"><Relationship Id="rId1" Type="'.$rel.'/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="'.$rel.'/styles" Target="styles.xml"/></Relationships>',
        'xl/styles.xml' => $xml.'<styleSheet xmlns="'.$ns.'"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF365EAA"/><bgColor indexed="64"/></patternFill></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
        'xl/worksheets/sheet1.xml' => $xml.'<worksheet xmlns="'.$ns.'"><dimension ref="A1:'.$lastColumn.$n.'"/><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A2" sqref="A2"/></sheetView></sheetViews><sheetFormatPr defaultRowHeight="15"/><cols><col min="1" max="1" width="32" customWidth="1"/><col min="2" max="2" width="58" customWidth="1"/><col min="3" max="3" width="26" customWidth="1"/><col min="4" max="6" width="20" customWidth="1"/><col min="7" max="7" width="48" customWidth="1"/></cols><sheetData>'.$rows.'</sheetData><autoFilter ref="A1:'.$lastColumn.$n.'"/></worksheet>',
    ];
    return afms_excel_zip($files);
}

function afms_template_excel($id) {
    if (!afms_admin() || !afms_enabled()) wp_die('Access denied.', '', ['response'=>403]);
    $template = afms_row('templates', $id);
    if (!$template) wp_die('Template not found.', '', ['response'=>404]);
    $data = afms_template_workbook(afms_read($template), afms_users());
    $name = sanitize_file_name('Template-'.$template->name.'.xlsx');
    if (!$name || substr($name,-5) !== '.xlsx') $name = 'Project-Template.xlsx';
    // Clean output buffers so the binary file is not corrupted by earlier output.
    while (ob_get_level() && @ob_end_clean()) {}
    nocache_headers();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="Project-Template.xlsx"; filename*=UTF-8\'\''.rawurlencode($name));
    header('Content-Length: '.strlen($data));
    echo $data;
    exit;
}

function afms_flow_excel($id) {
    if (!afms_enabled()) wp_die('Access denied.', '', ['response'=>403]);
    $flow=afms_row('flows',$id);if(!$flow)wp_die('Project flow not found.', '', ['response'=>404]);
    $structure=afms_read($flow);if(!afms_visible($structure))wp_die('Access denied.', '', ['response'=>403]);
    $projects=afms_projects();$project=$projects[$flow->project_id]->project_name??'Project';
    $data=afms_template_workbook($structure,afms_users(),true);
    $name=sanitize_file_name('Project-Milestones-'.$project.'.xlsx');if(!$name||substr($name,-5)!=='.xlsx')$name='Project-Milestones.xlsx';
    while(ob_get_level() && @ob_end_clean()){}
    nocache_headers();header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="Project-Milestones.xlsx"; filename*=UTF-8\'\''.rawurlencode($name));
    header('Content-Length: '.strlen($data));echo $data;exit;
}
