<?php

require_once 'vendor/autoload.php';

use App\Models\User;
use App\Models\Teacher;
use App\Models\Academy;
use Illuminate\Support\Facades\Hash;

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "Testing Teacher Password Update...\n\n";

try {
    // Get an existing teacher
    $teacher = Teacher::with('user')->first();
    if (!$teacher) {
        echo "No teacher found. Please create a teacher first.\n";
        exit(1);
    }

    echo "Testing with Teacher: {$teacher->name} (ID: {$teacher->id})\n";
    echo "Current Email: {$teacher->email}\n\n";

    // Test password update
    $newPassword = 'UpdatedPassword123!';
    
    echo "Updating password to: {$newPassword}\n";
    
    // Update the user's password
    if ($teacher->user) {
        $teacher->user->update([
            'password' => Hash::make($newPassword)
        ]);
        echo "✓ Password updated successfully\n";
        
        // Test login with new password
        $loginUser = User::where('email', $teacher->email)->first();
        if ($loginUser && Hash::check($newPassword, $loginUser->password)) {
            echo "✓ New password works correctly!\n";
        } else {
            echo "✗ New password failed!\n";
        }
        
        // Test that old password doesn't work
        $oldPassword = 'AdminSpecifiedPassword123!';
        if ($loginUser && !Hash::check($oldPassword, $loginUser->password)) {
            echo "✓ Old password correctly rejected\n";
        } else {
            echo "✗ Old password still works (this is unexpected)\n";
        }
        
    } else {
        echo "✗ No user account found for teacher\n";
    }

    echo "\n=== PASSWORD UPDATE TEST COMPLETED ===\n";
    echo "Teacher can now login with updated password:\n";
    echo "Email: {$teacher->email}\n";
    echo "New Password: {$newPassword}\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
