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

namespace testing\datagenerator;

use SchoolUtils;
use UserUtils;

/**
 * Generates ExamSys school.
 *
 * @author Joseph Baxter <joseph.baxter@nottingham.ac.uk>
 * @copyright Copyright (c) 2019 The University of Nottingham
 * @package testing
 * @subpackage datagenerator
 */
class school extends generator
{
    /** @var int Stores how many schools have been created. */
    protected static $schoolscreated = 0;

    /**
     * Create a new school
     *
     * @param array parameters
     *  string parameters[school]
     *  string parameters[facultyID]
     * options are ($code, $externalid, $externalsys)
     * @throws data_error If passed parameter is invalid
     * @return array
     */
    public function create_school($parameters)
    {
        if (empty($parameters['facultyID'])) {
            if (empty($parameters['faculty'])) {
                throw new data_error('facultyID or faculty must be provided');
            }
            $parameters['facultyID'] = \FacultyUtils::facultyid_by_name($parameters['faculty'], $this->db);
        }
        $schoolscreated = ++self::$schoolscreated;
        $defaults = ['school' => 'School ' . $schoolscreated,'code' => null, 'externalid' => null, 'externalsys' => null,
            'facultyID' => $parameters['facultyID']];
        $settings = $this->set_defaults_and_clean($defaults, $parameters);
        $schoolid = SchoolUtils::add_school($parameters['facultyID'], $settings['school'], $this->db, $settings['code'], $settings['externalid'], $settings['externalsys']);
        if (!$schoolid) {
            throw new data_error('Create new faculty failed with parameters: ' . implode('--', $settings));
        }
        $settings['id'] = $schoolid;
        return $settings;
    }

    /**
     * Adds a new admin to the school.
     *
     * Required parameters:
     * - username: The username of the user
     * - school: The database id of the school
     *
     * @param array $parameters
     * @return void
     */
    public function addSchoolAdmin(array $parameters): void
    {
        $schoolid = $parameters['school'];
        $username = $parameters['username'];
        $userid = UserUtils::username_exists($username, $this->db);

        $result = $this->db->prepare('INSERT INTO admin_access VALUES (NULL, ?, ?)');
        $result->bind_param('ii', $userid, $schoolid);
        $result->execute();
        if ($result->affected_rows < 1) {
            throw new data_error('could not add user as school admin. Error: ' . $result->error);
        }
        $result->close();
    }
}
