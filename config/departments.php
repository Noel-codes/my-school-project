<?php
// config/departments.php
// This configuration file defines the hierarchical list of faculties and departments.

// The master map: Faculty Name => [List of Departments]
$faculty_department_map = [
    'Agriculture' => ['Agricultural Economics','Crop Science','Food Science and Technology','Animal Science','Soil Science'],
    'Arts' => ['Archaeology and Tourism','English and Literary Studies','Fine and Applied Arts','History & International Studies','Mass Communication','Music'],
    'Biological Sciences' => ['Biochemistry','Botany','Microbiology','Zoology'],
    'Biomedical Sciences' => ['Anatomy','Physiology'],
    'Business Administration' => ['Accountancy','Banking and Finance','Management','Marketing'],
    'Dentistry' => ['Child Dental Health','Preventive Dentistry','Oral Surgery'],
    'Education' => ['Adult Education','Arts Education','Educational Foundations','Library and Information Science','Science Education','Vocational Teacher Education'],
    'Engineering' => ['Agricultural and Bioresources Engineering','Civil Engineering','Electrical Engineering','Mechanical Engineering'],
    'Environmental Studies' => ['Architecture','Estate Management','Geoinformatics and Surveying','Urban and Regional Planning'],
    'Health Sciences & Technology' => ['Medical Laboratory Sciences','Medical Radiography and Radiological Sciences','Nursing Sciences','Medical Rehabilitation'],
    'Law' => ['Public and Private Law','Property and Commercial Law','International Law & Jurisprudence'],
    'Medical Sciences' => ['Surgery','Medicine','Pediatrics','Obstetrics & Gynaecology','Radiology'],
    'Pharmaceutical Sciences' => ['Clinical Pharmacy','Pharmacognosy','Pharmacology and Toxicology','Pharmaceutical Technology'],
    'Physical Sciences' => ['Computer Science','Geology','Mathematics','Physics & Astronomy','Pure and Industrial Chemistry','Statistics'],
    'Social Sciences' => ['Economics','Geography','Political Science','Psychology','Public Administration & Local Government','Sociology & Anthropology'],
    'Veterinary Medicine' => ['Veterinary Anatomy','Veterinary Medicine','Veterinary Pathology & Microbiology','Veterinary Surgery'],
    'Other' => ['College of Postgraduate Studies','School of General Studies']
];

// Flat list of faculties (for the first dropdown)
$faculties = array_keys($faculty_department_map);

// Flattened list of all departments (for easy lookup/validation elsewhere)
$departments = [];
foreach ($faculty_department_map as $dept_list) {
    $departments = array_merge($departments, $dept_list);
}
?>