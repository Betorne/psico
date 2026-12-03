<?php

namespace Database\Seeders;

use App\Enums\EvaluationStatus;
use App\Models\Company;
use App\Models\Evaluation;
use App\Models\EvaluationGroup;
use App\Models\EvaluationType;
use App\Models\JobPosition;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@psico.test'],
            [
                'name' => 'Administrador PsicoEval',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        if (Company::query()->exists()) {
            return;
        }

        $companies = [
            [
                'name' => 'Constructora Andes S.A.C.',
                'tax_id' => '20512345678',
                'email' => 'rrhh@andes.pe',
                'phone' => '+51 987 654 321',
                'address' => 'Av. Javier Prado Este 2450, Lima',
            ],
            [
                'name' => 'Clínica San Rafael',
                'tax_id' => '20487654321',
                'email' => 'talento@sanrafael.pe',
                'phone' => '+51 956 112 233',
                'address' => 'Calle Los Cedros 128, San Isidro',
            ],
            [
                'name' => 'Retail Nova S.A.',
                'tax_id' => '20601234567',
                'email' => 'gestionhumana@novaretail.pe',
                'phone' => '+51 944 778 990',
                'address' => 'Centro Comercial Plaza Norte, Lima',
            ],
        ];

        $companyModels = collect($companies)->mapWithKeys(
            fn (array $data) => [$data['name'] => Company::create($data + ['is_active' => true])],
        );

        $positionsData = [
            'Constructora Andes S.A.C.' => [
                'Ingeniero Civil' => 'Supervisión de obra y seguridad en campo.',
                'Maestro de Obra' => 'Coordinación de cuadrillas y avance de obra.',
                'Operario de Maquinaria' => 'Operación de maquinaria pesada.',
                'Asistente Administrativo' => 'Soporte documentario y atención interna.',
            ],
            'Clínica San Rafael' => [
                'Enfermera' => 'Cuidado y acompañamiento de pacientes.',
                'Médico General' => 'Atención ambulatoria y emergencias.',
                'Recepcionista' => 'Atención al paciente y coordinación de citas.',
            ],
            'Retail Nova S.A.' => [
                'Cajero' => 'Atención en caja y cobro a clientes.',
                'Jefe de Tienda' => 'Gestión del equipo y metas comerciales.',
                'Almacenero' => 'Recepción, control y despacho de mercadería.',
            ],
        ];

        $positions = collect();

        foreach ($positionsData as $companyName => $items) {
            $company = $companyModels[$companyName];

            foreach ($items as $name => $description) {
                $positions[$companyName.'|'.$name] = JobPosition::create([
                    'company_id' => $company->id,
                    'name' => $name,
                    'description' => $description,
                    'is_active' => true,
                ]);
            }
        }

        $workersData = [
            ['Constructora Andes S.A.C.', 'Ingeniero Civil', 'Lucía', 'Ramírez Torres', 'DNI', '45872103', 'F', '1990-04-12'],
            ['Constructora Andes S.A.C.', 'Maestro de Obra', 'Carlos', 'Quispe Huamán', 'DNI', '41258967', 'M', '1985-09-23'],
            ['Constructora Andes S.A.C.', 'Operario de Maquinaria', 'Miguel', 'Flores Ccahuana', 'DNI', '73451289', 'M', '1994-02-08'],
            ['Constructora Andes S.A.C.', 'Asistente Administrativo', 'Daniela', 'Vargas Salazar', 'DNI', '70561234', 'F', '1998-11-30'],
            ['Clínica San Rafael', 'Enfermera', 'Patricia', 'Mendoza Ríos', 'DNI', '44567812', 'F', '1988-06-17'],
            ['Clínica San Rafael', 'Médico General', 'Jorge', 'Salinas Paredes', 'DNI', '40234567', 'M', '1982-03-05'],
            ['Clínica San Rafael', 'Recepcionista', 'Camila', 'Rojas Delgado', 'DNI', '74125896', 'F', '2000-08-21'],
            ['Retail Nova S.A.', 'Cajero', 'Diego', 'Huerta Lozano', 'DNI', '72894561', 'M', '1997-01-14'],
            ['Retail Nova S.A.', 'Jefe de Tienda', 'Valeria', 'Castro Núñez', 'DNI', '46781235', 'F', '1991-12-03'],
            ['Retail Nova S.A.', 'Almacenero', 'Renzo', 'Álvarez Poma', 'DNI', '75412368', 'M', '1995-07-27'],
        ];

        $workers = collect();

        foreach ($workersData as $index => [$companyName, $positionName, $firstName, $lastName, $docType, $docNumber, $gender, $birthDate]) {
            $workers->push(Worker::create([
                'company_id' => $companyModels[$companyName]->id,
                'job_position_id' => $positions[$companyName.'|'.$positionName]->id,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'document_type' => $docType,
                'document_number' => $docNumber,
                'email' => strtolower($firstName.'.'.$lastName[0]).'@example.com',
                'phone' => '+51 9'.str_pad((string) (12345678 + $index * 137), 8, '0', STR_PAD_LEFT),
                'birth_date' => $birthDate,
                'gender' => $gender,
                'is_active' => true,
            ]));
        }

        $typesData = [
            ['PSI-01', 'Entrevista Psicológica', 'Entrevista', 45, 'Entrevista estructurada de historia personal y laboral.'],
            ['PSI-02', 'Test de Personalidad 16PF', 'Personalidad', 60, 'Evalúa 16 factores de la personalidad.'],
            ['PSI-03', 'Inventario de Depresión de Beck', 'Clínica', 20, 'Tamizaje de sintomatología depresiva.'],
            ['PSI-04', 'Test de Ansiedad de Hamilton', 'Clínica', 20, 'Evaluación de sintomatología ansiosa.'],
            ['PSI-05', 'Test de Raven', 'Inteligencia', 40, 'Medida de inteligencia no verbal.'],
            ['PSI-06', 'Test de Atención D2', 'Atención', 15, 'Evaluación de atención selectiva y concentración.'],
            ['PSI-07', 'Cuestionario de Valores de Allport', 'Personalidad', 30, 'Identifica valores e intereses personales.'],
            ['PSI-08', 'Test de Cleaver', 'Laboral', 45, 'Evaluación de comportamiento laboral y competencias.'],
            ['PSI-09', 'Test de Dominó', 'Inteligencia', 30, 'Medida de inteligencia general.'],
            ['PSI-10', 'Test de Frases Incompletas', 'Proyectiva', 30, 'Exploración de conflictos y dinámica personal.'],
            ['PSI-11', 'Escala de Clima Laboral', 'Laboral', 20, 'Percepción del clima organizacional.'],
            ['PSI-12', 'Test de Bender', 'Proyectiva', 20, 'Evaluación perceptomotora y madurez visomotora.'],
        ];

        $types = collect($typesData)->mapWithKeys(
            fn (array $data) => [$data[0] => EvaluationType::create([
                'code' => $data[0],
                'name' => $data[1],
                'category' => $data[2],
                'duration_minutes' => $data[3],
                'description' => $data[4],
                'is_active' => true,
            ])],
        );

        $groupsData = [
            'Batería Operativa' => [
                'description' => 'Evaluación para personal operativo y de almacén.',
                'types' => ['PSI-01', 'PSI-06', 'PSI-08', 'PSI-02'],
                'positions' => [
                    ['Constructora Andes S.A.C.', 'Operario de Maquinaria'],
                    ['Constructora Andes S.A.C.', 'Maestro de Obra'],
                    ['Retail Nova S.A.', 'Almacenero'],
                ],
            ],
            'Batería Administrativa' => [
                'description' => 'Perfil para puestos administrativos y de atención al cliente.',
                'types' => ['PSI-01', 'PSI-02', 'PSI-05', 'PSI-06', 'PSI-11'],
                'positions' => [
                    ['Constructora Andes S.A.C.', 'Asistente Administrativo'],
                    ['Clínica San Rafael', 'Recepcionista'],
                    ['Retail Nova S.A.', 'Cajero'],
                ],
            ],
            'Batería Salud' => [
                'description' => 'Evaluación clínica para personal asistencial.',
                'types' => ['PSI-01', 'PSI-02', 'PSI-03', 'PSI-04', 'PSI-12'],
                'positions' => [
                    ['Clínica San Rafael', 'Enfermera'],
                    ['Clínica San Rafael', 'Médico General'],
                ],
            ],
            'Batería Supervisión' => [
                'description' => 'Perfil para jefaturas, supervisión y toma de decisiones.',
                'types' => ['PSI-01', 'PSI-02', 'PSI-07', 'PSI-08', 'PSI-11'],
                'positions' => [
                    ['Constructora Andes S.A.C.', 'Ingeniero Civil'],
                    ['Retail Nova S.A.', 'Jefe de Tienda'],
                ],
            ],
        ];

        $groups = collect();

        foreach ($groupsData as $name => $data) {
            $group = EvaluationGroup::create([
                'name' => $name,
                'description' => $data['description'],
                'is_active' => true,
            ]);

            $group->types()->sync(collect($data['types'])->map(fn (string $code) => $types[$code]->id)->all());
            $group->jobPositions()->sync(
                collect($data['positions'])
                    ->map(fn (array $position) => $positions[$position[0].'|'.$position[1]]->id)
                    ->all(),
            );

            $groups[$name] = $group;
        }

        $evaluationsData = [
            ['Constructora Andes S.A.C.', 0, 'Ingeniero Civil', 'Batería Supervisión', EvaluationStatus::Completed, '-12 days', 5],
            ['Clínica San Rafael', 4, 'Enfermera', 'Batería Salud', EvaluationStatus::InProgress, '-3 days', 3],
            ['Retail Nova S.A.', 7, 'Cajero', 'Batería Administrativa', EvaluationStatus::Pending, '+1 day', 0],
            ['Constructora Andes S.A.C.', 2, 'Operario de Maquinaria', 'Batería Operativa', EvaluationStatus::Pending, '+2 days', 0],
            ['Retail Nova S.A.', 8, 'Jefe de Tienda', 'Batería Supervisión', EvaluationStatus::Completed, '-20 days', 5],
            ['Clínica San Rafael', 6, 'Recepcionista', 'Batería Administrativa', EvaluationStatus::Cancelled, '-6 days', 0],
        ];

        foreach ($evaluationsData as [$companyName, $workerIndex, $positionName, $groupName, $status, $date, $completedItems]) {
            $worker = $workers[$workerIndex];
            $group = $groups[$groupName];

            $evaluation = Evaluation::create([
                'company_id' => $companyModels[$companyName]->id,
                'worker_id' => $worker->id,
                'job_position_id' => $positions[$companyName.'|'.$positionName]->id,
                'evaluation_group_id' => $group->id,
                'code' => Evaluation::nextCode(),
                'status' => $status,
                'scheduled_for' => Carbon::now()->modify($date)->toDateString(),
                'completed_at' => $status === EvaluationStatus::Completed ? Carbon::now()->modify($date)->addHours(3) : null,
                'notes' => 'Evaluación generada automáticamente desde la batería asignada al cargo.',
            ]);

            foreach ($group->types as $index => $type) {
                $isCompleted = $index < $completedItems;
                $isInProgress = $status === EvaluationStatus::InProgress && $index === $completedItems;

                $evaluation->items()->create([
                    'evaluation_type_id' => $type->id,
                    'status' => $isCompleted
                        ? EvaluationStatus::Completed
                        : ($isInProgress ? EvaluationStatus::InProgress : EvaluationStatus::Pending),
                    'score' => $isCompleted ? 60 + (($index * 7) % 35) : null,
                    'percentile' => $isCompleted ? 40 + (($index * 11) % 55) : null,
                    'result' => $isCompleted ? 'Resultado dentro del rango esperado para el perfil del cargo.' : null,
                    'completed_at' => $isCompleted ? Carbon::now()->modify($date)->addHours(1 + $index) : null,
                ]);
            }
        }
    }
}
