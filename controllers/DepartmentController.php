<?php
require_once __DIR__ . '/BaseController.php';

class DepartmentController extends BaseController {
    public function __construct() {
        parent::__construct('tbldepartment');
    }
}
