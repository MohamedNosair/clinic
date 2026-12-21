<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Enums\AppointmentType;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Demo data, one tenant per clinic:
 * - a one-doctor clinic (Dr. Ibrahim is its manager and its doctor);
 * - a medical center with a manager and three doctors;
 * - a clinic whose subscription is suspended (nobody there can sign in);
 * - a clinic that has just applied and waits for activation.
 * Each has its own patients, ~3 months of appointments, medical history
 * and prescriptions. Today's appointments are generated around the
 * current time so the dashboard shows a live-looking day.
 */
class ClinicSeeder extends Seeder
{
    private const OPEN_HOUR = 10;

    private const CLOSE_HOUR = 22;

    public const PASSWORD = 'password';

    public function run(): void
    {
        mt_srand(2026);
        $today = Carbon::today();
        $now = Carbon::now();

        $setups = [
            [
                'clinic' => ['name' => 'عيادة د. إبراهيم منصور للباطنة', 'address' => '45 شارع جامعة الدول العربية، المهندسين، الجيزة', 'phone' => '02 3761 2200', 'hours' => 'من السبت إلى الخميس، 4 م إلى 10 م'],
                'status' => SubscriptionStatus::Active, 'ends' => $today->copy()->addMonths(5), 'plan' => 3,
                'manager' => ['name' => 'د. إبراهيم منصور', 'email' => 'ibrahim@clinic.test', 'doctor' => ['specialty' => 'باطنة', 'room' => '1', 'consultation_fee' => 400, 'phone' => '01001234567']],
                'doctors' => [],
                'patients' => 55,
            ],
            [
                'clinic' => ['name' => 'مركز الشفاء التخصصي', 'address' => '12 شارع التحرير، الدقي، الجيزة', 'phone' => '02 3333 4444', 'hours' => 'يومياً من 10 ص إلى 10 م عدا الجمعة'],
                'status' => SubscriptionStatus::Active, 'ends' => $today->copy()->addDays(9), 'plan' => 1,
                'manager' => ['name' => 'أ. نهى سليمان', 'email' => 'shifa@clinic.test', 'doctor' => null],
                'doctors' => [
                    ['name' => 'د. منى عبد الرحمن', 'email' => 'mona@clinic.test', 'specialty' => 'أطفال', 'room' => '1', 'consultation_fee' => 350, 'phone' => '01112345678'],
                    ['name' => 'د. كريم فؤاد', 'email' => 'karim@clinic.test', 'specialty' => 'أسنان', 'room' => '2', 'consultation_fee' => 300, 'phone' => '01223456789'],
                    ['name' => 'د. سارة الشريف', 'email' => 'sara@clinic.test', 'specialty' => 'جلدية', 'room' => '3', 'consultation_fee' => 450, 'phone' => '01534567890'],
                ],
                'patients' => 105,
            ],
            [
                'clinic' => ['name' => 'عيادة د. يوسف حلمي للعظام', 'address' => '8 شارع مصطفى النحاس، مدينة نصر، القاهرة', 'phone' => '02 2274 9090', 'hours' => 'السبت والاثنين والأربعاء، 5 م إلى 9 م'],
                'status' => SubscriptionStatus::Suspended, 'ends' => $today->copy()->addDays(20), 'plan' => 1,
                'manager' => ['name' => 'د. يوسف حلمي', 'email' => 'youssef@clinic.test', 'doctor' => ['specialty' => 'عظام', 'room' => '1', 'consultation_fee' => 500, 'phone' => '01045678901']],
                'doctors' => [],
                'patients' => 25,
            ],
            [
                'clinic' => ['name' => 'عيادة د. هالة عادل للنساء والتوليد', 'address' => 'سموحة، الإسكندرية', 'phone' => '03 425 1188', 'hours' => null],
                'status' => SubscriptionStatus::Pending, 'ends' => null, 'plan' => null,
                'manager' => ['name' => 'د. هالة عادل', 'email' => 'hala@clinic.test', 'doctor' => ['specialty' => 'نساء وتوليد', 'room' => '1', 'consultation_fee' => 450, 'phone' => '01156789012']],
                'doctors' => [],
                'patients' => 0,
            ],
        ];

        /** @var Collection<int, Doctor> $working */
        $working = collect();
        $patientsByDoctor = [];

        foreach ($setups as $setup) {
            $clinic = Clinic::create([
                ...$setup['clinic'],
                'subscription_status' => $setup['status'],
                'subscription_ends_at' => $setup['ends']?->toDateString(),
            ]);

            if ($setup['plan']) {
                $this->seedPayments($clinic, $setup['ends'], $setup['plan']);
            }

            $manager = $this->account($clinic, $setup['manager']['name'], $setup['manager']['email'], UserRole::Manager);
            $doctors = collect();

            if ($profile = $setup['manager']['doctor']) {
                $doctors->push($this->doctorFor($manager, $clinic, $profile));
            }

            foreach ($setup['doctors'] as $d) {
                $user = $this->account($clinic, $d['name'], $d['email'], UserRole::Doctor);
                $doctors->push($this->doctorFor($user, $clinic, $d));
            }

            // A clinic that has only applied has no patients or visits yet.
            if ($setup['patients'] > 0) {
                $patientsByDoctor += $this->seedPatients($clinic, $setup['patients'], $doctors->pluck('id')->all());
                $working = $working->merge($doctors);
            }
        }

        $suspendedClinics = Clinic::where('subscription_status', SubscriptionStatus::Suspended)->pluck('id')->all();
        $rows = [];

        for ($offset = -90; $offset <= 7; $offset++) {
            $day = $today->copy()->addDays($offset);

            if ($day->isFriday()) {
                continue; // Clinics are closed on Fridays.
            }

            foreach ($working as $doctor) {
                // The suspended clinic stopped seeing patients ten days ago.
                if (in_array($doctor->clinic_id, $suspendedClinics, true) && $offset > -10) {
                    continue;
                }

                // Each doctor works most days, not all of them.
                if ($offset !== 0 && mt_rand(1, 100) > 80) {
                    continue;
                }

                $slots = $this->slotsFor($day, $offset === 0 ? 10 : mt_rand(6, 12));

                foreach ($slots as $start) {
                    $rows[] = $this->appointmentRow($doctor, $patientsByDoctor[$doctor->id], $start, $now);
                }
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('appointments')->insert($chunk);
        }

        $this->ensureLiveDay($now);
        $this->seedMedicalRecords($working->keyBy('id'));
    }

    private function account(Clinic $clinic, string $name, string $email, UserRole $role): User
    {
        return User::create([
            'name' => $name,
            'email' => $email,
            'password' => self::PASSWORD,
            'role' => $role,
            'clinic_id' => $clinic->id,
            'email_verified_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $profile
     */
    private function doctorFor(User $user, Clinic $clinic, array $profile): Doctor
    {
        return $user->doctor()->create([
            'clinic_id' => $clinic->id,
            'name' => $user->name,
            'specialty' => $profile['specialty'],
            'room' => $profile['room'],
            'phone' => $profile['phone'],
            'consultation_fee' => $profile['consultation_fee'],
        ]);
    }

    private function seedPayments(Clinic $clinic, Carbon $endsAt, int $months): void
    {
        $price = SubscriptionPayment::PRICE_PER_MONTH;
        $amount = $months === 12 ? $price * 10 : $price * $months;
        $end = $endsAt->copy();
        $floor = Carbon::today()->subMonths(10);

        while (true) {
            $start = $end->copy()->subMonthsNoOverflow($months)->addDay();

            SubscriptionPayment::create([
                'clinic_id' => $clinic->id,
                'amount' => $amount,
                'months' => $months,
                'starts_on' => $start->toDateString(),
                'ends_on' => $end->toDateString(),
                'paid_at' => $start->copy()->subDays(mt_rand(0, 3))->setTime(mt_rand(10, 16), mt_rand(0, 59)),
                'note' => $months === 12 ? 'اشتراك سنوي بخصم شهرين' : null,
            ]);

            if ($start->lessThanOrEqualTo($floor)) {
                break;
            }

            $end = $start->copy()->subDay();
        }
    }

    /**
     * A medical record for every completed visit, worded for the doctor's specialty.
     *
     * @param  Collection<int, Doctor>  $doctors
     */
    private function seedMedicalRecords(Collection $doctors): void
    {
        $cases = [
            'باطنة' => [
                ['ألم في المعدة وحموضة', 'ارتجاع مريئي', 'أوميبرازول 40 مجم قبل الإفطار لمدة 4 أسابيع، وتجنب الأكل قبل النوم'],
                ['صداع ودوخة', 'ارتفاع ضغط الدم', 'أملوديبين 5 مجم يومياً، وتقليل الملح، ومتابعة قياس الضغط'],
                ['عطش وكثرة تبول', 'سكري من النوع الثاني', 'ميتفورمين 500 مجم مرتين يومياً مع نظام غذائي'],
                ['حرارة وكحة', 'التهاب شعبي حاد', 'أموكسيسيلين 1 جم مرتين يومياً لمدة أسبوع، وشراب للكحة'],
                ['إرهاق عام', 'أنيميا نقص الحديد', 'كبسولات حديد يومياً لمدة 3 شهور، وتحليل صورة دم بعد شهر'],
            ],
            'أطفال' => [
                ['حرارة ورشح', 'نزلة برد فيروسية', 'باراسيتامول شراب حسب الوزن، وسوائل دافئة'],
                ['إسهال وترجيع', 'نزلة معوية', 'محلول معالجة الجفاف، وزنك شراب لمدة 10 أيام'],
                ['ألم في الأذن', 'التهاب الأذن الوسطى', 'أموكسيسيلين شراب لمدة 7 أيام، ومسكن'],
                ['متابعة نمو', 'نمو طبيعي للسن', 'استكمال التطعيمات، وفيتامين د نقط'],
                ['طفح جلدي', 'حساسية جلدية', 'مضاد هيستامين شراب، وكريم مرطب'],
            ],
            'أسنان' => [
                ['ألم في ضرس', 'تسوس عميق', 'حشو عصب على جلستين، ومسكن عند اللزوم'],
                ['نزيف لثة', 'التهاب لثة', 'تنظيف جير، وغسول فم كلورهيكسيدين'],
                ['كسر في سن أمامي', 'كسر بالمينا', 'حشو تجميلي كومبوزيت'],
                ['متابعة', 'بعد حشو عصب', 'تركيب طربوش في الجلسة القادمة'],
                ['حساسية من البارد', 'انحسار لثة', 'معجون لحساسية الأسنان، وفرشاة ناعمة'],
            ],
            'جلدية' => [
                ['حبوب في الوجه', 'حب شباب متوسط', 'كريم أدابالين ليلاً، وغسول مناسب، وواقي شمس'],
                ['حكة شديدة', 'إكزيما', 'كريم كورتيزون خفيف لمدة أسبوع، ومرطب يومي'],
                ['تساقط شعر', 'تساقط شعر كربي', 'مينوكسيديل 5٪، وتحليل فيريتين وفيتامين د'],
                ['بقع فاتحة', 'بهاق', 'كريم تاكروليمس، ومتابعة بعد شهر'],
                ['قشرة وحكة بالرأس', 'التهاب جلد دهني', 'شامبو كيتوكونازول مرتين أسبوعياً'],
            ],
            'عظام' => [
                ['ألم أسفل الظهر', 'شد عضلي قطني', 'مسكن ومرخي عضلات، وعلاج طبيعي 10 جلسات'],
                ['ألم في الركبة', 'خشونة الركبة', 'جلوكوزامين، وتمارين تقوية، وتقليل الوزن'],
                ['التواء الكاحل', 'التواء من الدرجة الثانية', 'رباط ضاغط، ورفع القدم، وراحة أسبوعين'],
                ['تنميل في اليد', 'متلازمة النفق الرسغي', 'جبيرة ليلية، وفيتامين ب'],
                ['ألم الكتف', 'التهاب أوتار الكتف', 'حقنة موضعية، وعلاج طبيعي'],
            ],
        ];
        $notes = ['تم شرح خطة العلاج للمريض', 'يحتاج تحليل صورة دم كاملة', 'تحسن ملحوظ عن الزيارة السابقة', 'المريض ملتزم بالعلاج', null, null, null];

        $rows = DB::table('appointments')
            ->where('status', AppointmentStatus::Completed->value)
            ->orderBy('id')
            ->get(['id', 'clinic_id', 'patient_id', 'doctor_id', 'scheduled_at', 'completed_at']);

        $records = $rows->map(function ($a) use ($cases, $notes, $doctors) {
            $specialty = $doctors[$a->doctor_id]->specialty;
            [$complaint, $diagnosis, $treatment] = $cases[$specialty][array_rand($cases[$specialty])];
            $visit = Carbon::parse($a->scheduled_at);
            $isChild = $specialty === 'أطفال';

            return [
                'clinic_id' => $a->clinic_id,
                'patient_id' => $a->patient_id,
                'doctor_id' => $a->doctor_id,
                'appointment_id' => $a->id,
                'visit_date' => $visit->toDateString(),
                'complaint' => $complaint,
                'diagnosis' => $diagnosis,
                'treatment' => $treatment,
                'notes' => $notes[array_rand($notes)],
                'blood_pressure' => $isChild || $specialty === 'أسنان' ? null : mt_rand(105, 150).'/'.mt_rand(65, 95),
                'weight_kg' => $isChild ? mt_rand(80, 400) / 10 : mt_rand(550, 1050) / 10,
                'temperature_c' => mt_rand(365, 385) / 10,
                'follow_up_on' => mt_rand(1, 100) <= 30 ? $visit->copy()->addDays(14)->toDateString() : null,
                'created_at' => $a->completed_at ?? $a->scheduled_at,
                'updated_at' => $a->completed_at ?? $a->scheduled_at,
            ];
        })->all();

        foreach (array_chunk($records, 500) as $chunk) {
            DB::table('medical_records')->insert($chunk);
        }

        $this->seedPrescriptions($doctors);
    }

    /**
     * Most visits leave with a prescription.
     *
     * @param  Collection<int, Doctor>  $doctors
     */
    private function seedPrescriptions(Collection $doctors): void
    {
        $drugs = [
            'باطنة' => [['أوميبرازول 40 مجم', 'كبسولة', 'مرة يومياً قبل الإفطار', '4 أسابيع'], ['أملوديبين 5 مجم', 'قرص', 'مرة يومياً', 'مستمر'], ['ميتفورمين 500 مجم', 'قرص', 'مرتين يومياً بعد الأكل', 'مستمر'], ['أموكسيسيلين 1 جم', 'قرص', 'مرتين يومياً', '7 أيام'], ['باراسيتامول 500 مجم', 'قرص', 'عند اللزوم كل 8 ساعات', '5 أيام']],
            'أطفال' => [['باراسيتامول شراب 120 مجم/5 مل', '5 مل', 'كل 6 ساعات عند الحرارة', '3 أيام'], ['محلول معالجة الجفاف', 'كيس على 200 مل', 'بعد كل مرة إسهال', '3 أيام'], ['أموكسيسيلين شراب 250 مجم', '5 مل', 'كل 8 ساعات', '7 أيام'], ['فيتامين د نقط', '2 نقطة', 'مرة يومياً', '3 شهور'], ['زنك شراب', '5 مل', 'مرة يومياً', '10 أيام']],
            'أسنان' => [['إيبوبروفين 400 مجم', 'قرص', 'كل 8 ساعات بعد الأكل', '3 أيام'], ['غسول كلورهيكسيدين', 'مضمضة 15 مل', 'مرتين يومياً', 'أسبوعين'], ['أموكسيسيلين/كلافيولانيك 1 جم', 'قرص', 'مرتين يومياً', '5 أيام'], ['معجون للأسنان الحساسة', 'استخدام عادي', 'مرتين يومياً', 'مستمر']],
            'جلدية' => [['كريم أدابالين 0.1٪', 'طبقة رقيقة', 'مساءً', '3 شهور'], ['كريم هيدروكورتيزون 1٪', 'طبقة رقيقة', 'مرتين يومياً', '7 أيام'], ['مرطب جلد', 'دهان', '3 مرات يومياً', 'مستمر'], ['شامبو كيتوكونازول 2٪', 'غسيل الشعر', 'مرتين أسبوعياً', '4 أسابيع'], ['واقي شمس SPF 50', 'دهان', 'كل 3 ساعات نهاراً', 'مستمر']],
            'عظام' => [['ديكلوفيناك 50 مجم', 'قرص', 'مرتين يومياً بعد الأكل', '5 أيام'], ['مرخي عضلات', 'قرص', 'مساءً', '7 أيام'], ['جلوكوزامين 1500 مجم', 'كيس', 'مرة يومياً', '3 شهور'], ['جل مسكن موضعي', 'دهان', '3 مرات يومياً', 'أسبوعين'], ['فيتامين ب المركب', 'قرص', 'مرة يومياً', 'شهر']],
        ];
        $instructions = [
            'الالتزام بمواعيد الدواء، والمراجعة عند عدم التحسن.',
            'شرب سوائل كثيرة والراحة التامة.',
            'تجنب المسكنات على معدة فارغة.',
            'الرجوع للعيادة فوراً عند ظهور أي حساسية من الدواء.',
            null,
        ];

        $records = DB::table('medical_records')->orderBy('id')->get(['id', 'clinic_id', 'patient_id', 'doctor_id', 'created_at']);
        $rows = [];
        $numbers = []; // prescription numbers run per clinic

        foreach ($records as $r) {
            if (mt_rand(1, 100) > 65) {
                continue;
            }

            $list = $drugs[$doctors[$r->doctor_id]->specialty];
            $picked = array_slice($this->shuffled($list), 0, mt_rand(1, 3));
            $numbers[$r->clinic_id] = ($numbers[$r->clinic_id] ?? 0) + 1;

            $rows[] = [
                'clinic_id' => $r->clinic_id,
                'medical_record_id' => $r->id,
                'patient_id' => $r->patient_id,
                'doctor_id' => $r->doctor_id,
                'code' => sprintf('RX-%06d', $numbers[$r->clinic_id]),
                'items' => json_encode(array_map(fn (array $d) => [
                    'name' => $d[0], 'dose' => $d[1], 'frequency' => $d[2], 'duration' => $d[3],
                ], $picked), JSON_UNESCAPED_UNICODE),
                'instructions' => $instructions[array_rand($instructions)],
                'created_at' => $r->created_at,
                'updated_at' => $r->created_at,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('prescriptions')->insert($chunk);
        }
    }

    /**
     * @template T
     *
     * @param  array<int, T>  $items
     * @return array<int, T>
     */
    private function shuffled(array $items): array
    {
        shuffle($items);

        return $items;
    }

    /**
     * @param  array<int, int>  $doctorIds
     * @return array<int, list<int>> patient ids keyed by doctor id
     */
    private function seedPatients(Clinic $clinic, int $count, array $doctorIds): array
    {
        $bloodTypes = ['A+', 'A-', 'B+', 'B-', 'AB+', 'O+', 'O+', 'O-'];
        $allergies = ['بنسلين', 'سلفا', 'الأسبرين', 'المكسرات', 'اللاكتوز'];
        $chronic = ['ضغط مرتفع', 'سكري', 'ربو', 'قصور الغدة الدرقية'];
        $male = ['محمد', 'أحمد', 'محمود', 'مصطفى', 'عمر', 'خالد', 'حسن', 'إبراهيم', 'يوسف', 'علي', 'طارق', 'هشام', 'شريف', 'كريم', 'عمرو', 'ياسين', 'آدم', 'مازن', 'زياد', 'سيف'];
        $female = ['فاطمة', 'مريم', 'نور', 'سلمى', 'هدى', 'آية', 'منة', 'دينا', 'رانيا', 'ياسمين', 'هبة', 'سارة', 'ملك', 'جنى', 'ليلى', 'نادية', 'إيمان', 'شيماء', 'رحمة', 'حبيبة'];
        $fathers = ['محمد', 'أحمد', 'محمود', 'عبد الله', 'سعيد', 'حسين', 'جمال', 'سمير', 'عادل', 'فتحي', 'رضا', 'ناصر', 'صلاح', 'أشرف', 'وليد'];
        $families = ['عبد العزيز', 'الشافعي', 'منصور', 'النجار', 'الجندي', 'سالم', 'فهمي', 'رمضان', 'البنا', 'عثمان', 'زكي', 'الحسيني', 'شاهين', 'غنيم', 'المصري', 'بدوي', 'قاسم', 'حجازي'];
        $prefixes = ['010', '011', '012', '015'];

        $ids = array_fill_keys($doctorIds, []);

        for ($i = 1; $i <= $count; $i++) {
            $gender = mt_rand(0, 1) ? 'male' : 'female';
            $first = $gender === 'male' ? $male[array_rand($male)] : $female[array_rand($female)];
            $createdAt = Carbon::now()->subDays(mt_rand(0, 400))->setTime(mt_rand(10, 21), mt_rand(0, 59));

            $doctorId = $doctorIds[($i - 1) % count($doctorIds)];
            $patient = Patient::create([
                'clinic_id' => $clinic->id,
                'doctor_id' => $doctorId,
                'blood_type' => mt_rand(1, 100) <= 70 ? $bloodTypes[array_rand($bloodTypes)] : null,
                'allergies' => mt_rand(1, 100) <= 15 ? $allergies[array_rand($allergies)] : null,
                'chronic_conditions' => mt_rand(1, 100) <= 25 ? $chronic[array_rand($chronic)] : null,
                'file_number' => sprintf('P-%05d', 1000 + $i),
                'name' => $first.' '.$fathers[array_rand($fathers)].' '.$families[array_rand($families)],
                'phone' => $prefixes[array_rand($prefixes)].str_pad((string) mt_rand(0, 99999999), 8, '0', STR_PAD_LEFT),
                'gender' => $gender,
                'birth_date' => Carbon::now()->subYears(mt_rand(1, 78))->subDays(mt_rand(0, 364))->toDateString(),
            ]);
            $patient->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();
            $ids[$doctorId][] = $patient->id;
        }

        return $ids;
    }

    /**
     * Pick distinct, sorted 20-minute slots inside opening hours.
     *
     * @return list<Carbon>
     */
    private function slotsFor(Carbon $day, int $count): array
    {
        $totalSlots = (self::CLOSE_HOUR - self::OPEN_HOUR) * 3;
        $slots = range(0, $totalSlots - 1);
        shuffle($slots);
        $picked = array_slice($slots, 0, min($count, $totalSlots));
        sort($picked);

        return array_map(
            fn (int $slot) => $day->copy()->setTime(self::OPEN_HOUR, 0)->addMinutes($slot * 20),
            $picked,
        );
    }

    /**
     * @param  list<int>  $patientIds
     * @return array<string, mixed>
     */
    private function appointmentRow(Doctor $doctor, array $patientIds, Carbon $start, Carbon $now): array
    {
        $types = [AppointmentType::NewVisit, AppointmentType::FollowUp, AppointmentType::FollowUp, AppointmentType::Consultation, AppointmentType::Procedure];
        $type = $types[array_rand($types)];
        $end = $start->copy()->addMinutes(20);

        $status = AppointmentStatus::Scheduled;
        $checkedIn = $started = $completed = null;

        if ($end->lessThan($now)) {
            $roll = mt_rand(1, 100);
            $status = match (true) {
                $roll <= 84 => AppointmentStatus::Completed,
                $roll <= 92 => AppointmentStatus::NoShow,
                default => AppointmentStatus::Cancelled,
            };

            if ($status === AppointmentStatus::Completed) {
                $checkedIn = $start->copy()->subMinutes(mt_rand(5, 25));
                $started = $start->copy()->addMinutes(mt_rand(0, 15));
                $completed = $started->copy()->addMinutes(mt_rand(10, 25));
            }
        }

        $fee = match ($type) {
            AppointmentType::FollowUp => (int) round($doctor->consultation_fee * 0.5),
            AppointmentType::Procedure => (int) round($doctor->consultation_fee * 1.5),
            default => $doctor->consultation_fee,
        };

        return [
            'clinic_id' => $doctor->clinic_id,
            'patient_id' => $patientIds[array_rand($patientIds)],
            'doctor_id' => $doctor->id,
            'scheduled_at' => $start->toDateTimeString(),
            'duration_minutes' => 20,
            'type' => $type->value,
            'status' => $status->value,
            'checked_in_at' => $checkedIn?->toDateTimeString(),
            'started_at' => $started?->toDateTimeString(),
            'completed_at' => $completed?->toDateTimeString(),
            'fee' => $fee,
            'created_at' => $start->copy()->subDays(mt_rand(1, 10))->toDateTimeString(),
            'updated_at' => $start->toDateTimeString(),
        ];
    }

    /**
     * During opening hours, make today look like a working clinic:
     * one patient inside with each doctor and a few people in the waiting room.
     */
    private function ensureLiveDay(Carbon $now): void
    {
        if ($now->hour < self::OPEN_HOUR || $now->hour >= self::CLOSE_HOUR || $now->isFriday()) {
            return;
        }

        $todays = DB::table('appointments')
            ->whereDate('scheduled_at', $now->toDateString())
            ->orderBy('scheduled_at')
            ->get()
            ->groupBy('doctor_id');

        foreach ($todays as $appointments) {
            // A recent past-due appointment (last 90 minutes) becomes "in progress".
            $current = $appointments->filter(fn ($a) => Carbon::parse($a->scheduled_at)->between($now->copy()->subMinutes(90), $now))->last();

            if ($current) {
                $scheduled = Carbon::parse($current->scheduled_at);
                DB::table('appointments')->where('id', $current->id)->update([
                    'status' => AppointmentStatus::InProgress->value,
                    'checked_in_at' => $scheduled->copy()->subMinutes(mt_rand(5, 20)),
                    'started_at' => $now->copy()->subMinutes(mt_rand(2, 12)),
                    'completed_at' => null,
                ]);
            }

            // Upcoming patients within the next ~80 minutes have already arrived.
            $appointments
                ->filter(fn ($a) => Carbon::parse($a->scheduled_at)->between($now, $now->copy()->addMinutes(80)))
                ->each(function ($a) use ($now) {
                    DB::table('appointments')->where('id', $a->id)->update([
                        'status' => AppointmentStatus::CheckedIn->value,
                        'checked_in_at' => $now->copy()->subMinutes(mt_rand(3, 45)),
                    ]);
                });
        }
    }
}
