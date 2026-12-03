<?php

// This file is part of ExamSys
//
// ExamSys is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// ExamSys is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with ExamSys.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Add some test data to ExamSys, for developer use
 *
 * @author Adrian Fish <adrian.r.fish@gmail.com>
 * @copyright Copyright (c) 2026 Adrian Fish
 */

// Only run from the command line!
if (PHP_SAPI != 'cli') {
    die("Please run this script from the CLI!\n");
}

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'include' . DIRECTORY_SEPARATOR . 'autoload.inc.php';
autoloader::init();

// use the factory to create a Faker\Generator instance
$faker = Faker\Factory::create();
// generate data by calling methods
cli_utils::prompt($faker->name());

cli_utils::prompt('HERE1');

// Lets look to see what arguments have been passed.
$options = 'hu:p:s:t:n:';
$longoptions = [
  'help',
];

$optionslist = getopt($options, $longoptions);

$db_user = $optionslist['u'];
$db_password = $optionslist['p'];
$db_host = $optionslist['s'];
$db_port = $optionslist['t'];
$db_name = $optionslist['n'];

$db = new mysqli($db_host, $db_user, $db_password, $db_name, $db_port);

if (mysqli_connect_error()) {
    cli_utils::prompt(mysqli_connect_error());
}

\testing\datagenerator\loader::set_database($db);

$config_file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'seed_config.json';

if (!file_exists($config_file)) {
    cli_utils::prompt('seed_config.json is requried to seed test data in ExamSys.' . $error);
}

$facultyGenerator = \testing\datagenerator\loader::get('faculty', 'core');
$schoolGenerator = \testing\datagenerator\loader::get('school', 'core');
$courseGenerator = \testing\datagenerator\loader::get('course', 'core');

$config_json = file_get_contents($config_file);
$config = json_decode($config_json);

foreach ($config->faculties as $f) {

    try {
        $fs = $facultyGenerator->create_faculty(['name' => $f->name, 'code' => $f->code, 'externalid' => $f->externalId]);
        foreach ($f->schools as $s) {
            $ss = $schoolGenerator->create_school(['facultyID' => $fs['id'], 'school' => $s->school, 'code' => $s->code]);
            foreach ($s->courses as $c) {
                $cs = $courseGenerator->create_course([
                    'schoolid' => $ss['id'],
                    'name' => $c->name,
                    'description' => $c->description, 
                    'externalid' => $c->externalId]);
            }
        }
    } catch (Exception $e) {
        cli_utils::prompt($e);
    }
}


exit(0);
