<?php

namespace App\Http\Requests;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'mobile_number' => preg_replace('/\D/', '', (string) $this->input('mobile_number')),
            'aadhaar_number' => preg_replace('/\D/', '', (string) $this->input('aadhaar_number')),
            'full_name' => trim((string) $this->input('full_name')),
        ]);
    }

    public function rules(): array
    {
        $rules = [
            'form_token' => ['required', 'string', 'max:64'],
            'full_name' => ['required', 'string', 'min:3', 'max:120', "regex:/^[\p{L}\p{M}\s.'-]+$/u"],
            'mobile_number' => ['required', 'digits:10'],
            'age' => ['required', 'integer', 'min:1', 'max:110'],
            'gender' => ['required', Rule::in(array_keys(config('yatra.genders')))],
            'address' => ['required', 'string', 'min:10', 'max:500'],
            'consent' => ['accepted'],
        ];

        if (Setting::flag('collect_identity')) {
            $required = Setting::flag('identity_required');
            $rules['document_type'] = [$required ? 'required' : 'nullable', Rule::in(array_keys(config('yatra.identity_types')))];
            $rules['document'] = [$required ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'mimetypes:image/jpeg,image/png,application/pdf', 'max:5120'];
            if (Setting::flag('identity_allow_aadhaar_number')) {
                $rules['aadhaar_number'] = [Rule::requiredIf(fn () => $this->input('document_type') === 'aadhaar' && $required), 'nullable', 'digits:12'];
            }
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'form_token.required' => 'फॉर्म अमान्य है, कृपया पेज को पुनः खोलें।',
            'full_name.required' => 'कृपया यात्री का पूरा नाम लिखें।',
            'full_name.min' => 'नाम कम से कम 3 अक्षरों का होना चाहिए।',
            'full_name.regex' => 'नाम में केवल अक्षर एवं स्पेस का प्रयोग करें।',
            'full_name.max' => 'नाम बहुत लंबा है।',
            'mobile_number.required' => 'कृपया मोबाइल नंबर लिखें।',
            'mobile_number.digits' => 'मोबाइल नंबर 10 अंकों का होना चाहिए।',
            'age.required' => 'कृपया आयु लिखें।',
            'age.integer' => 'आयु केवल अंकों में लिखें।',
            'age.min' => 'कृपया सही आयु लिखें।',
            'age.max' => 'कृपया सही आयु लिखें (अधिकतम 110)।',
            'gender.required' => 'कृपया लिंग चुनें।',
            'gender.in' => 'कृपया सही लिंग चुनें।',
            'address.required' => 'कृपया पूरा पता लिखें।',
            'address.min' => 'कृपया पूरा पता लिखें (कम से कम 10 अक्षर)।',
            'consent.accepted' => 'आगे बढ़ने के लिए गोपनीयता सहमति देना आवश्यक है।',
            'document_type.required' => 'कृपया पहचान पत्र का प्रकार चुनें।',
            'document_type.in' => 'कृपया सही पहचान पत्र प्रकार चुनें।',
            'document.required' => 'कृपया पहचान पत्र अपलोड करें।',
            'document.mimes' => 'केवल JPG, JPEG, PNG अथवा PDF फ़ाइल स्वीकार की जाती है।',
            'document.mimetypes' => 'केवल JPG, JPEG, PNG अथवा PDF फ़ाइल स्वीकार की जाती है।',
            'document.max' => 'फ़ाइल का आकार अधिकतम 5 MB होना चाहिए।',
            'document.uploaded' => 'फ़ाइल अपलोड नहीं हो सकी। कृपया 5 MB से छोटी फ़ाइल चुनें।',
            'aadhaar_number.required' => 'कृपया 12 अंकों का आधार नंबर लिखें।',
            'aadhaar_number.digits' => 'आधार नंबर 12 अंकों का होना चाहिए।',
        ];
    }
}
