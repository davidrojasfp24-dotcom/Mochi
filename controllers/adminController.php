<?php

include_once("models/MochiDAO.php");
include_once("models/Mochi.php");

class adminController{

    public function index()
    {
        $view = "views/admin/admin.php";
        include_once 'views/main.php';
    }
}