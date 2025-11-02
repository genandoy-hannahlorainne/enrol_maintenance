<?php
require_once __DIR__ . '/BaseController.php';

class RoomController extends BaseController {
    public function __construct() {
        parent::__construct('tblroom');
    }
}
