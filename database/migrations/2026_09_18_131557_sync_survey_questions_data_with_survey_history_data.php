<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class SyncSurveyQuestionsDataWithSurveyHistoryData extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        $customerHistories = DB::table('customer_histories')->whereNull('survey_data')->get();

        foreach ($customerHistories as $key => $customerHistory) {
            if ($customerHistory->type) {
                $customerDetails = DB::table('customer_details')->where('type', $customerHistory->type)->get();
            } else {
                $customerDetails = DB::table('customer_details')->get();
            }

            $survey_data = [];
            $answers = json_decode($customerHistory->answers, true);
            foreach ($customerDetails as $key2 => $customerDetail) {
                $survey_data[] = [
                    'question'         => $customerDetail->question,
                    'score'            => $customerDetail->score,
                    'question_comment' => '',
                    'rating'           => $answers[$key2] ?? '',
                ];
            }

            DB::table('customer_histories')->where('id', $customerHistory->id)->update(['survey_data'   => json_encode($survey_data)]);
        }

    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        //
    }
}
