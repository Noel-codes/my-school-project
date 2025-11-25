<?php
// extractors.php
require_once 'vendor/autoload.php';

use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Element\AbstractElement;
use PhpOffice\PhpWord\Element\Text; // Explicitly use Text element


// ----------------------------------------------------
// HELPER FUNCTION: Recursively extracts text from any element
// ----------------------------------------------------
function extract_element_text(AbstractElement $element) {
    $text = '';
    
    // 1. Explicitly check for simple text elements (like Text)
    if ($element instanceof Text) {
        // Concatenate ONLY the string returned by getText(), plus a newline
        $text .= $element->getText() . "\n";
    }
    
    // 2. Check if the element is a container (TextRun, Paragraph, Title, etc.)
    // Note: We use method_exists because many containers implement getElements()
    elseif (method_exists($element, 'getElements')) {
        foreach ($element->getElements() as $childElement) {
            // Recursively process child elements and append the resulting string
            $text .= extract_element_text($childElement); 
        }
    }
    // Any other element type (Image, Table, Break, etc.) is ignored, returning an empty string.
    
    return $text;
}

// ----------------------------------------------------
// CORE FUNCTION: Extracts text from DOCX
// ----------------------------------------------------
function docx_to_text($filePath) {
    try {
        $phpWord = IOFactory::load($filePath);
        $text = '';
        
        foreach ($phpWord->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                // Use the new helper function to safely extract text
                $text .= extract_element_text($element);
            }
        }
        return $text;
        
    } catch (\Exception $e) {
        // Log the error if the file fails to load
        error_log("DOCX Extraction Error: " . $e->getMessage());
        return false;
    }
}

// ----------------------------------------------------
// CORE FUNCTION: Extracts text from TXT
// ----------------------------------------------------
function txt_to_text($filePath) {
    if (file_exists($filePath)) {
        return file_get_contents($filePath);
    }
    return false;
}


// ----------------------------------------------------
// HEURISTIC EXTRACTION
// ----------------------------------------------------
function heuristic_extract($t) {

    // As fallback, try to get first lines as title/author
    $lines = preg_split('/[\r\n]+/', trim($t));
    $fields = [];
    
    // Initialize fields that are needed in the final return
    $fields['title'] = '';
    $fields['author'] = '';
    $fields['supervisor'] = '';
    $fields['year'] = '';
    $fields['abstract'] = '';
    
    if(empty($fields['title']) && count($lines) > 0){
        $first = trim($lines[0]);
        if(strlen($first) > 6 && strlen($first) < 200) $fields['title'] = $first;
    }
    if(empty($fields['author']) && count($lines) > 1){
        $second = trim($lines[1]);
        if(strlen($second) < 100) $fields['author'] = $second;
    }

    return $fields;
}


// ----------------------------------------------------
// MAIN METADATA EXTRACTION FUNCTION
// ----------------------------------------------------
function extract_metadata_from_file($realpath){
    $ext = strtolower(pathinfo($realpath, PATHINFO_EXTENSION));
    $text = false;
    
    if($ext === 'docx') {
        $text = docx_to_text($realpath);
    } elseif($ext === 'txt') {
        $text = txt_to_text($realpath);
    } elseif($ext === 'pdf') {
        // PDF extraction not implemented by default.
        return false;
    } else {
        return false;
    }

    if($text){
        return heuristic_extract($text);
    }
    return false;
}
?>