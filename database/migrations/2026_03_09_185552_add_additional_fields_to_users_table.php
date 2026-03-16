<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->string('secondary_phone')->nullable()->after('phone');
            $table->date('date_of_birth')->nullable()->after('secondary_phone');
            $table->string('education')->nullable()->after('date_of_birth');
            $table->text('education_details')->nullable()->after('education');
            $table->integer('experience_years')->nullable()->after('education_details');
            $table->text('experience_details')->nullable()->after('experience_years');
            $table->decimal('salary', 10, 2)->nullable()->after('experience_details');
            $table->date('joining_date')->nullable()->after('salary');
            $table->string('designation')->nullable()->after('joining_date');
            $table->text('address')->nullable()->after('designation');
            $table->string('city')->nullable()->after('address');
            $table->string('state')->nullable()->after('city');
            $table->string('postal_code')->nullable()->after('state');
            $table->string('emergency_contact_name')->nullable()->after('postal_code');
            $table->string('emergency_contact_phone')->nullable()->after('emergency_contact_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone',
                'secondary_phone',
                'date_of_birth',
                'education',
                'education_details',
                'experience_years',
                'experience_details',
                'salary',
                'joining_date',
                'designation',
                'address',
                'city',
                'state',
                'postal_code',
                'emergency_contact_name',
                'emergency_contact_phone',
            ]);
        });
    }
};
