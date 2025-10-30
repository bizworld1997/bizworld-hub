<?php

function bzw_generate_password() {
    $prefix = 'bzw';
    $digits = 5;

    // Generate a random number with the specified number of digits
    $random_number = str_pad(mt_rand(0, pow(10, $digits) - 1), $digits, '0', STR_PAD_LEFT);

    // Combine the prefix with the random number
    return $prefix . $random_number;
}

function bzw_generate_student_password($studentFirstName, $studentLastName){
    // Generate the student username
    $student_username = strtolower(substr($studentFirstName, 0, 1) . $studentLastName);

    // Check if the username already exists
    if (username_exists($student_username)) {
        $suffix = 1;
        while (username_exists($student_username . $suffix)) {
            $suffix++;
        }
        $student_username .= $suffix;
    }

    return $student_username;
}

function bzw_generate_student_username($firstName, $lastName) {
    // Convert to lowercase
    $firstNameLower = strtolower($firstName);
    $lastNameLower = strtolower($lastName);
    
    // Get first letter of first name
    $firstLetter = substr($firstNameLower, 0, 1);
    
    // Remove spaces and special characters from last name
    $lastNameClean = preg_replace('/[^a-z0-9]/', '', $lastNameLower);
    
    // Create the base username (first letter + last name)
    $baseUsername = $firstLetter . $lastNameClean;
    
    // Check if the base username already exists
    if (!username_exists($baseUsername)) {
        return $baseUsername;
    }
    
    // If username exists, append a number
    $counter = 1;
    while ($counter <= 999) {
        $newUsername = $baseUsername . $counter;
        if (!username_exists($newUsername)) {
            return $newUsername;
        }
        $counter++;
    }
    
    // If all options are exhausted, return null
    return null;
}

function upload_import_file() {
    check_ajax_referer('bulk_student_create_nonce', 'security');

    $school_id = isset($_POST['school_id']) ? intval($_POST['school_id']) : 0;
	$classroom_slug = isset($_POST['classroom_slug']) ? sanitize_text_field($_POST['classroom_slug']) : '';
    $classroom_id = isset($_POST['classroom_id']) ? intval($_POST['classroom_id']) : 0;
    $file = isset($_FILES['file']) ? $_FILES['file'] : null;
    $passwordType = isset($_POST['selectedPasswordMode']) ? sanitize_text_field($_POST['selectedPasswordMode']) : ''; 
    $file_name = isset($_POST['file_name']) ? sanitize_text_field($_POST['file_name']) : '';

    if (!$file) {
        wp_send_json_error('No file uploaded.');
        wp_die();
    }

    if (!$school_id) {
        wp_send_json_error('School ID is required.');
        wp_die();
    }

    if (!$classroom_id || !$classroom_slug) {
        wp_send_json_error('Classroom information is required.');
        wp_die();
    }

    // Check seat availability before processing
    if (function_exists('is_bzw_manager') && is_bzw_manager()) {
        $purchased_seats = (int) groups_get_groupmeta($classroom_id, 'classroom_purchased_seats', true);
        $global_seats = CLASSROOM_BASE_SEATS + $purchased_seats;
        $student_count = count(get_classroom_students($classroom_id));
        $available_seats = $global_seats - $student_count;
        
        // If no seats available, return error immediately
        if ($available_seats <= 0) {
            wp_send_json_error('Cannot import students: No available seats in this classroom.');
            wp_die();
        }
    }

    // Prepare upload directory
    $upload_dir = wp_upload_dir();
    $upload_path = $upload_dir['basedir'] . '/students-import/';
    
    // Create directories if they don't exist
    if (!file_exists($upload_path)) {
        wp_mkdir_p($upload_path);
    }
    
    // Check if upload directory is writable
    if (!is_writable($upload_path)) {
        wp_send_json_error('Upload directory is not writable. Please contact your administrator.');
        wp_die();
    }

    // Get file extension
    $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Generate a unique filename
    $timestamp = time();
    $unique_id = uniqid();
    $upload_filename = $timestamp . '_' . $unique_id . '_' . pathinfo($file['name'], PATHINFO_FILENAME) . '-' . $classroom_slug . '.' . $file_extension;
    $uploaded_file = $upload_path . $upload_filename;

    // Instead of move_uploaded_file (which uses TEMP), directly write file contents
    $uploaded_contents = file_get_contents($file['tmp_name']);
    if ($uploaded_contents === false) {
        // Try direct access to the binary data
        $uploaded_contents = file_get_contents('php://input');
        if ($uploaded_contents === false) {
            wp_send_json_error('Could not read uploaded file data.');
            wp_die();
        }
    }
    
    // Write contents directly to our destination
    if (file_put_contents($uploaded_file, $uploaded_contents)) {
        $sheetData = [];
        $totalRows = 0;
        
        // Process based on file type
        if ($file_extension == 'csv') {
            // Process CSV file
            if (($handle = fopen($uploaded_file, "r")) !== FALSE) {
                while (($row = fgetcsv($handle)) !== FALSE) {
                    $sheetData[] = $row;
                }
                fclose($handle);
                $totalRows = count($sheetData) - 1; // Subtract 1 for header row
            } else {
                wp_send_json_error('Failed to open CSV file for reading.');
                wp_die();
            }
        } else {
            // Process Excel file
            if (!class_exists('BZWXLSXReader')) {
                // Check if the file exists before including it
                if (!file_exists(BZW_DEP . 'BZWexcel.php')) {
                    wp_send_json_error('Required Excel reader file not found at ' . BZW_DEP . 'BZWexcel.php');
                    wp_die();
                }
                
                require_once BZW_DEP . 'BZWexcel.php';
                
                // Check if class exists after inclusion
                if (!class_exists('BZWXLSXReader')) {
                    wp_send_json_error('Excel reader class not found after including the file.');
                    wp_die();
                }

                try {
                    $reader = new BZWXLSXReader();
                    $reader->open($uploaded_file);

                    foreach ($reader->getSheetIterator() as $sheet) {
                        foreach ($sheet->getRowIterator() as $row) {
                            $sheetData[] = $row->toArray(); // Store row data
                        }
                    }

                    $reader->close();
                    $totalRows = count($sheetData) - 1;
                } catch (Exception $e) {
                    error_log('Excel reading error: ' . $e->getMessage());
                    wp_send_json_error($e->getMessage());
                    wp_die();
                }
            } else {
                wp_send_json_error('BZWXLSXReader class not found.');
                wp_die();
            }
        }
        
        // Get seat information to return with the response
        $seat_info = array();
        if (function_exists('is_bzw_manager') && is_bzw_manager()) {
            $purchased_seats = (int) groups_get_groupmeta($classroom_id, 'classroom_purchased_seats', true);
            $global_seats = CLASSROOM_BASE_SEATS + $purchased_seats;
            $student_count = count(get_classroom_students($classroom_id));
            $available_seats = $global_seats - $student_count;
            
            $seat_info = array(
                'available_seats' => $available_seats,
                'total_seats' => $global_seats,
                'current_students' => $student_count,
                'students_to_import' => $totalRows
            );
        }
        
        // Return the total rows count, file path, and seat information
        wp_send_json_success(array(
            'totalRows' => $totalRows,
            'filePath' => $uploaded_file,
            'seats' => $seat_info
        ));
    } else {
        $upload_error = 'Failed to write uploaded file to destination. ';
        if (!is_writable($uploaded_file)) {
            $upload_error .= 'Destination is not writable.';
        }
        error_log($upload_error);
        wp_send_json_error($upload_error);
        wp_die();
    }
}

add_action('wp_ajax_upload_import_file', 'upload_import_file');


function process_excel_rows() {
    try {
        check_ajax_referer('bulk_student_create_nonce', 'security');

        global $blog_id, $wpdb;
        $school_id = isset($_POST['school_id']) ? intval($_POST['school_id']) : 0;
        $startRow = isset($_POST['startRow']) ? intval($_POST['startRow']) : 0;
        $chunkSize = 5; // 5 rows per batch
        $uploaded_file = isset($_POST['excelfile']) ? sanitize_text_field($_POST['excelfile']) : '';   
        // Always use text password mode
        $passwordType = 'text';
        $processedRows = isset($_POST['processedRows']) ? intval($_POST['processedRows']) : 0;
        $skippedRows = isset($_POST['skippedRows']) ? intval($_POST['skippedRows']) : 0;
        $totalRows = 0;
        $classroom_id = isset($_POST['classroom_id']) ? intval($_POST['classroom_id']) : 0;
        $classroom_name = bp_get_group_name(groups_get_group($classroom_id));
        $classroom_link = bp_get_group_permalink(groups_get_group($classroom_id));
        $classroom_students_tab = $classroom_link . 'students';
        $classroom_students_name = sprintf(__('%s Students', 'bzw-theme'), $classroom_name);
        $image_upload_dir = wp_upload_dir();
        $image_dir = $image_upload_dir['basedir'] . '/picture-passwords/';
        
        // Debug all POST parameters
        error_log("process_excel_rows called with: " . json_encode($_POST));
        
        if (!$uploaded_file) {
            throw new Exception('Failed to retrieve uploaded file.');
        }

        if (!file_exists($uploaded_file)) {
            throw new Exception('File does not exist: ' . $uploaded_file);
        }
        
        // Check the file content to diagnose issues
        $file_extension = strtolower(pathinfo($uploaded_file, PATHINFO_EXTENSION));
        if ($file_extension == 'csv') {
            if (($handle = fopen($uploaded_file, "r")) !== FALSE) {
                error_log("Reading all CSV rows to understand structure:");
                $row_number = 1;
                
                // Read and log the entire file structure
                while (($row = fgetcsv($handle)) !== FALSE) {
                    error_log("CSV row $row_number: " . json_encode($row));
                    $row_number++;
                }
                fclose($handle);
                
                // Reopen the file to examine content in detail
                $handle = fopen($uploaded_file, "r");
                $first_row = fgetcsv($handle);
                error_log("CSV first row structure: " . json_encode($first_row));
                fclose($handle);
            }
        }

        //$available_seats = get_classroom_available_seats($classroom_id);

        if (function_exists('is_bzw_manager') && is_bzw_manager()) :
            $manager_id = get_current_user_id();
            // Get seats for the specific classroom instead of all classrooms
            $purchased_seats = (int) groups_get_groupmeta($classroom_id, 'classroom_purchased_seats', true);
            $global_seats = CLASSROOM_BASE_SEATS + $purchased_seats;
            $student_count = count(get_classroom_students($classroom_id));
            $available_seats = $global_seats - $student_count;
        endif;   

        // Verify seat availability
        if ($available_seats <= 0) {
            $error_message = __('Cannot create student: No available seats in this classroom.', 'bzw-theme');
            throw new Exception($error_message);
        }
        
        // Determine file type based on extension
        $file_extension = strtolower(pathinfo($uploaded_file, PATHINFO_EXTENSION));
        $rowData = array();
        
        if ($file_extension == 'csv') {
            // Process CSV file
            if (($handle = fopen($uploaded_file, "r")) !== FALSE) {
                $rowIndex = 0;
                while (($data = fgetcsv($handle)) !== FALSE) {
                    $rowIndex++;
                    
                    // Skip rows until we reach the startRow
                    if ($rowIndex < $startRow) {
                        continue;
                    }
                    
                    // Stop processing after the chunk size is reached
                    if ($rowIndex >= $startRow + $chunkSize) {
                        $nextStartRow = $rowIndex;
                        fclose($handle);
                        // Process the last row before breaking
                        $rowData = $data;
                        break;
                    }
                    
                    $rowData = $data;
                    // Process this row
                    processStudentRow($rowData, $rowIndex, $school_id, $classroom_id, $passwordType, $image_dir, 
                                    $processedRows, $skippedRows, $available_seats, $classroom_name, 
                                    $classroom_students_tab, $classroom_students_name);
                }
                
                if (!feof($handle)) {
                    fclose($handle);
                }
            } else {
                throw new Exception('Failed to open CSV file for reading.');
            }
        } else {
            // Process Excel file
            if (!class_exists('BZWXLSXReader')) {
                // Check if the file exists before including it
                if (!file_exists(BZW_DEP . 'BZWexcel.php')) {
                    throw new Exception('Required Excel reader file not found at ' . BZW_DEP . 'BZWexcel.php');
                }
                
                require_once BZW_DEP . 'BZWexcel.php';
                
                // Check if class exists after inclusion
                if (!class_exists('BZWXLSXReader')) {
                    throw new Exception('Excel reader class not found after including the file.');
                }
            }

            $reader = new BZWXLSXReader();
            $reader->open($uploaded_file);

            foreach ($reader->getSheetIterator() as $sheet) {
                $rowIndex = 0;
                foreach ($sheet->getRowIterator() as $row) {
                    $rowIndex++;

                    // Skip rows until we reach the startRow
                    if ($rowIndex < $startRow) {
                        continue;
                    }

                    // Stop processing after the chunk size is reached
                    if ($rowIndex >= $startRow + $chunkSize) {
                        $nextStartRow = $rowIndex;
                        break 2; // Break out of both loops
                    }

                    // Get row data
                    $rowData = $row->toArray();
                    
                    // Process this row
                    processStudentRow($rowData, $rowIndex, $school_id, $classroom_id, $passwordType, $image_dir, 
                                    $processedRows, $skippedRows, $available_seats, $classroom_name, 
                                    $classroom_students_tab, $classroom_students_name);
                }
            }

            $reader->close();
        }
        
        // Send a default response if no rows were processed
        // This ensures we always return something
        if (!isset($nextStartRow)) {
            $nextStartRow = $startRow + $chunkSize;
        }
        
        // Default response if no rows were processed or if we need to send final batch status
        wp_send_json_success([
            'success' => true,
            'nextStartRow' => $nextStartRow,
            'processedRows' => $processedRows,
            'skippedRows' => $skippedRows,
            'classroom_id' => $classroom_id,
            'available_seats' => $available_seats,
            'classroom_name' => $classroom_name,
            'classroom_students_tab' => $classroom_students_tab,
            'classroom_students_name' => $classroom_students_name,
            'school_id' => $school_id,
            'status' => 'batch_complete'
        ]);

    } catch (Exception $e) {
        // Log the error for server-side debugging
        error_log('Excel processing error: ' . $e->getMessage());
        
        // Return detailed error information
        wp_send_json_error([
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);
        wp_die();
    } catch (Throwable $t) {
        // Handle PHP 7+ Throwable errors
        error_log('Excel processing throwable: ' . $t->getMessage());
        
        wp_send_json_error([
            'message' => $t->getMessage(),
            'file' => $t->getFile(),
            'line' => $t->getLine(),
            'trace' => $t->getTraceAsString()
        ]);
        wp_die();
    }
}

// Function to process a single student row
function processStudentRow($rowData, $rowIndex, $school_id, $classroom_id, $passwordType, $image_dir, 
                         &$processedRows, &$skippedRows, $available_seats, $classroom_name, 
                         $classroom_students_tab, $classroom_students_name) {
    global $blog_id, $wpdb;
    
    // Debug log to track row data
    error_log("Processing row $rowIndex: " . json_encode($rowData));
    
    // Verify column count (now just 2 columns: first name and last name)
    if (count($rowData) < 2) {
        error_log("Row $rowIndex skipped: Insufficient columns. Expected at least 2, got " . count($rowData));
        $skippedRows++;
        return; // Skip rows with insufficient data
    }

    $studentFirstName = trim($rowData[0]);
    $studentLastName = trim($rowData[1]);
    
    error_log("Row $rowIndex data: First name='$studentFirstName', Last name='$studentLastName'");

    // Skip empty rows
    if (empty($studentFirstName) || empty($studentLastName)) {
        error_log("Row $rowIndex skipped: Empty first or last name");
        $skippedRows++;
        return;
    }

    // Check for special characters in the first two columns
    // Using a much more permissive pattern that allows common name characters
    // Only block clearly problematic characters like * $ & @ # % ^ { } [ ] etc.
    if (preg_match('/[\*\$\&\@\#\%\^\{\}\[\]\<\>\|]/', $studentFirstName) ||
        preg_match('/[\*\$\&\@\#\%\^\{\}\[\]\<\>\|]/', $studentLastName)) {
        error_log("Row $rowIndex skipped: Special characters found in name");
        error_log("First name: $studentFirstName, Last name: $studentLastName");
        $skippedRows++;
        return; // Skip this row
    }
    
    // Allow common name characters like hyphens, apostrophes, periods
    error_log("Row $rowIndex: Name validation passed for $studentFirstName $studentLastName");

    // Generate the student username using our new method
    $student_username = bzw_generate_student_username($studentFirstName, $studentLastName);
    error_log("Row $rowIndex: Username generation attempt: $student_username");
    
    // If username generation failed, fallback to old method
    if ($student_username === null) {
        error_log("Row $rowIndex: Primary username generation failed, trying fallback");
        $school_trigram = groups_get_groupmeta($school_id, 'school_trigram');
        
        // Check if fallback function exists
        if (function_exists('generate_student_username_fallback')) {
            $student_username = generate_student_username_fallback($school_trigram);
            error_log("Row $rowIndex: Fallback username: $student_username");
        } else {
            // Create a simple fallback if the function doesn't exist
            error_log("Row $rowIndex: Fallback function not found, creating simple username");
            $student_username = 'student_' . uniqid();
        }
    }
    
    // Generate password using new pattern: first letter of first name + full last name (lowercase)
    $cleanFirstName = preg_replace('/[^a-zA-Z]/', '', $studentFirstName);
    $cleanLastName = preg_replace('/[^a-zA-Z]/', '', $studentLastName);
    
    if (!empty($cleanFirstName) && !empty($cleanLastName)) {
        $studentPassword = strtolower(substr($cleanFirstName, 0, 1) . $cleanLastName);
        // Debug log for password generation
        error_log("Bulk import password generated: {$studentFirstName} {$studentLastName} -> {$studentPassword}");
    } else {
        // Fallback to username if name cleaning fails
        $studentPassword = $student_username;
        error_log("Bulk import password fallback to username: {$studentPassword}");
    }
    
    $studentEmail = $student_username . '@bizworld.org';

    // Prepare the student data
    $userdata = array(
        'user_login' => $student_username,
        'user_pass' => $studentPassword,
        'user_email' => $studentEmail,
        'first_name' => $studentFirstName,
        'last_name' => $studentLastName,
        'role' => 'student'
    );

    // Create the student user
    $student_id = wp_insert_user($userdata);

    // Check for errors in user creation
    if (is_wp_error($student_id)) {
        error_log("Row $rowIndex skipped: User creation error - " . $student_id->get_error_message());
        $skippedRows++;
        return;
    }
    
    error_log("Row $rowIndex: User created with ID $student_id");

    // Assign the student to the classroom
    if ($classroom_id) {
        $result = groups_join_group($classroom_id, $student_id);
        if ($result) {
            // Set Student Profile               
            bp_set_member_type($student_id, 'student');
            //Update seats
            update_classroom_seats_on_student_action($classroom_id);
            error_log("Row $rowIndex: User successfully joined classroom group $classroom_id");
        } else {              
            error_log("Row $rowIndex skipped: Failed to add user to classroom group $classroom_id");
            $skippedRows++;
            return;
        }
    }
    
    // Enroll the student to the school as regulare member
    if ($school_id) {
        groups_join_group($school_id, $student_id);                 
    }

    // Update user meta
    update_user_meta($student_id, 'school', $school_id);   
    $lang_meta = $wpdb->get_blog_prefix($blog_id) . 'lang';    
    $school_language = groups_get_groupmeta($school_id, 'school_lang');            
    update_user_meta($student_id, $lang_meta, $school_language);

    // Student Password
    update_user_meta($student_id, 'password_type', $passwordType);

    if($passwordType == "picture" && !empty($student_id)){
        $picture_image = glob($image_dir . '*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE)[$rowIndex] ?? null;
        $student_picture_image = basename($picture_image);
        update_user_meta($student_id, 'picture_password_image', $student_picture_image);
        update_user_meta($student_id, 'text_password', '');
    } else if($passwordType == 'text' && !empty($student_id)){
        $password = sanitize_text_field($studentPassword);
        update_user_meta($student_id, 'text_password', $password);
        update_user_meta($student_id, 'picture_password_image', '');
        wp_set_password($password, $student_id);
        $student_info = get_userdata($student_id);
        if($student_info){
            // Store credentials in students_credentials table
            $std_cred_tbl = $wpdb->prefix . "students_credentials";

            $user_exists = $wpdb->get_row("SELECT * FROM $std_cred_tbl WHERE username = '$student_username'");
    
            if($user_exists) {
                // Update the user details if the user already exists
                $wpdb->update(
                    $std_cred_tbl,
                    array(
                        'username' => $student_username,
                        'stdcred' => $studentPassword,
                        'first_name' => $studentFirstName,
                        'last_name' => $studentLastName,
                    ),
                    array('username' => $student_username)
                );
            } else {
                // Insert the user if not exists (created)
                $wpdb->insert($std_cred_tbl, array(
                    'username' => $student_username,
                    'stdcred' => $studentPassword,
                    'first_name' => $studentFirstName,
                    'last_name' => $studentLastName,
                ));
            }
        }
    }

    $processedRows++;
    
    // Don't send JSON response here, just update the counters and continue processing
    // This allows the main function to handle the batch and send a single response
    // The wp_send_json_success call was terminating execution prematurely
    
    /* 
    // Old code that was causing premature termination:
    $response = array(
        'success' => true,
        'nextStartRow' => $rowIndex + 1,
        'processedRows' => $processedRows,
        'skippedRows' => $skippedRows,
        'classroom_id' => $classroom_id,
        'available_seats' => $available_seats,
        'classroom_name' => $classroom_name,
        'classroom_students_tab' => $classroom_students_tab,
        'classroom_students_name' => $classroom_students_name,
        'school_id' => $school_id,
    );
    
    // Include school_trigram only if it exists
    if (isset($school_trigram)) {
        $response['school_trigram'] = $school_trigram;
    }
    
    wp_send_json_success($response);
    */
}

add_action('wp_ajax_process_excel_rows', 'process_excel_rows');

// Removed duplicate check_classroom_seats handler - now handled in create.php as unified function

