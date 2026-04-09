<?php

return [
    'setores' => [
        ['id' => 1, 'nome' => 'UTI Adulto', 'sigla' => 'UTI'],
        ['id' => 2, 'nome' => 'Ala Sao Jose', 'sigla' => 'ASJ'],
        ['id' => 3, 'nome' => 'Ala Sao Bento', 'sigla' => 'ASB'],
    ],
    'pacientes' => [
        [
            'CD_PACIENTE' => 1001,
            'CD_ATENDIMENTO' => 9001,
            'NM_PACIENTE' => 'Marina Costa Ferreira',
            'DT_NASCIMENTO' => '1988-04-12',
            'NM_MAE' => 'Eliane Costa Ferreira',
            'SETOR' => 'UTI Adulto',
            'SETOR_ID' => 1,
            'DS_LEITO' => 'UTI-01',
            'MEDICO' => 'Dr. Rafael Almeida',
            'ESPECIALIDADE' => 'Clinica Medica',
            'DIAS_INTERNACAO' => 4,
            'DATA_INTERNACAO' => '2026-04-05 09:15:00',
            'IDADE' => 37,
            'DIAGNOSTICO_PRINCIPAL' => 'J18 - Pneumonia adquirida na comunidade',
            'ALERGIA' => 'Penicilina',
            'COMORBIDADES' => 'Hipertensao arterial sistemica; Asma',
        ],
        [
            'CD_PACIENTE' => 1002,
            'CD_ATENDIMENTO' => 9002,
            'NM_PACIENTE' => 'Carlos Henrique Souza',
            'DT_NASCIMENTO' => '1974-09-03',
            'NM_MAE' => 'Marta Souza',
            'SETOR' => 'UTI Adulto',
            'SETOR_ID' => 1,
            'DS_LEITO' => 'UTI-04',
            'MEDICO' => 'Dra. Bianca Prado',
            'ESPECIALIDADE' => 'Cardiologia',
            'DIAS_INTERNACAO' => 7,
            'DATA_INTERNACAO' => '2026-04-02 14:40:00',
            'IDADE' => 51,
            'DIAGNOSTICO_PRINCIPAL' => 'I50 - Insuficiencia cardiaca congestiva descompensada',
            'ALERGIA' => 'Nao informado',
            'COMORBIDADES' => 'Diabetes mellitus tipo 2; Dislipidemia',
        ],
        [
            'CD_PACIENTE' => 1003,
            'CD_ATENDIMENTO' => 9003,
            'NM_PACIENTE' => 'Ana Luiza Martins',
            'DT_NASCIMENTO' => '1993-11-21',
            'NM_MAE' => 'Patricia Martins',
            'SETOR' => 'Ala Sao Jose',
            'SETOR_ID' => 2,
            'DS_LEITO' => 'ASJ-12',
            'MEDICO' => 'Dr. Felipe Ramos',
            'ESPECIALIDADE' => 'Infectologia',
            'DIAS_INTERNACAO' => 2,
            'DATA_INTERNACAO' => '2026-04-07 18:20:00',
            'IDADE' => 32,
            'DIAGNOSTICO_PRINCIPAL' => 'N39 - Infeccao do trato urinario',
            'ALERGIA' => 'Dipirona',
            'COMORBIDADES' => 'Nao informado',
        ],
    ],
    'dispositivos' => [
        9001 => [
            'Cateter Venoso Central' => '4 dias de uso',
            'Cateter Vesical de Permanencia' => '2 dias de uso',
        ],
        9002 => [
            'Cateter Venoso Central' => '7 dias de uso',
        ],
        9003 => [
            'Cateter Vesical de Permanencia' => '1 dia de uso',
        ],
    ],
    'profilaxias' => [
        9001 => [
            'Ulcera de Estresse (IBP)' => [
                ['descricao' => 'Pantoprazol 40 mg EV - 1x ao dia', 'medicamento' => 'Pantoprazol 40 mg EV', 'frequencia' => '1x ao dia', 'data_inicio' => '08/04/2026 08:00'],
            ],
            'TEV (Anticoagulante)' => [
                ['descricao' => 'Enoxaparina 40 mg SC - 1x ao dia', 'medicamento' => 'Enoxaparina 40 mg SC', 'frequencia' => '1x ao dia', 'data_inicio' => '08/04/2026 08:00'],
            ],
            'Lesao de Cornea' => [
                ['descricao' => 'Nao prescrita', 'medicamento' => '', 'frequencia' => '', 'data_inicio' => ''],
            ],
            'Antibioticos' => [
                ['descricao' => 'Ceftriaxona 1 g EV - 12/12h', 'medicamento' => 'Ceftriaxona 1 g EV', 'frequencia' => '12/12h', 'data_inicio' => '08/04/2026 08:00'],
            ],
            'Analgesia' => [
                ['descricao' => 'Dipirona 1 g EV - se necessario', 'medicamento' => 'Dipirona 1 g EV', 'frequencia' => 'Se necessario', 'data_inicio' => '08/04/2026 08:00'],
            ],
            'Diureticos' => [
                ['descricao' => 'Nao prescrita', 'medicamento' => '', 'frequencia' => '', 'data_inicio' => ''],
            ],
        ],
        9002 => [
            'Ulcera de Estresse (IBP)' => [
                ['descricao' => 'Omeprazol 40 mg EV - 1x ao dia', 'medicamento' => 'Omeprazol 40 mg EV', 'frequencia' => '1x ao dia', 'data_inicio' => '08/04/2026 08:00'],
            ],
            'TEV (Anticoagulante)' => [
                ['descricao' => 'Heparina 5000 UI SC - 8/8h', 'medicamento' => 'Heparina 5000 UI SC', 'frequencia' => '8/8h', 'data_inicio' => '08/04/2026 08:00'],
            ],
            'Lesao de Cornea' => [
                ['descricao' => 'Nao prescrita', 'medicamento' => '', 'frequencia' => '', 'data_inicio' => ''],
            ],
            'Antibioticos' => [
                ['descricao' => 'Nao prescrita', 'medicamento' => '', 'frequencia' => '', 'data_inicio' => ''],
            ],
            'Analgesia' => [
                ['descricao' => 'Paracetamol 750 mg VO - 8/8h', 'medicamento' => 'Paracetamol 750 mg VO', 'frequencia' => '8/8h', 'data_inicio' => '08/04/2026 08:00'],
            ],
            'Diureticos' => [
                ['descricao' => 'Furosemida 40 mg EV - 12/12h', 'medicamento' => 'Furosemida 40 mg EV', 'frequencia' => '12/12h', 'data_inicio' => '08/04/2026 08:00'],
            ],
        ],
        9003 => [
            'Ulcera de Estresse (IBP)' => [
                ['descricao' => 'Nao prescrita', 'medicamento' => '', 'frequencia' => '', 'data_inicio' => ''],
            ],
            'TEV (Anticoagulante)' => [
                ['descricao' => 'Nao prescrita', 'medicamento' => '', 'frequencia' => '', 'data_inicio' => ''],
            ],
            'Lesao de Cornea' => [
                ['descricao' => 'Nao prescrita', 'medicamento' => '', 'frequencia' => '', 'data_inicio' => ''],
            ],
            'Antibioticos' => [
                ['descricao' => 'Ciprofloxacino 400 mg EV - 12/12h', 'medicamento' => 'Ciprofloxacino 400 mg EV', 'frequencia' => '12/12h', 'data_inicio' => '08/04/2026 08:00'],
            ],
            'Analgesia' => [
                ['descricao' => 'Dipirona 1 g VO - se necessario', 'medicamento' => 'Dipirona 1 g VO', 'frequencia' => 'Se necessario', 'data_inicio' => '08/04/2026 08:00'],
            ],
            'Diureticos' => [
                ['descricao' => 'Nao prescrita', 'medicamento' => '', 'frequencia' => '', 'data_inicio' => ''],
            ],
        ],
    ],
    'medicamentos' => [
        9001 => [
            'Outros' => ['Hidratacao venosa 0,9% 500 mL', 'Budesonida 200 mcg inalatoria'],
            'Analgésicos' => ['Dipirona 1 g EV'],
            'Antibióticos' => ['Ceftriaxona 1 g EV'],
            'TEV' => ['Enoxaparina 40 mg SC'],
        ],
        9002 => [
            'Outros' => ['Losartana 50 mg VO', 'Espironolactona 25 mg VO'],
            'Analgésicos' => ['Paracetamol 750 mg VO'],
            'Diuréticos' => ['Furosemida 40 mg EV'],
        ],
        9003 => [
            'Outros' => ['Soro fisiologico 0,9% 500 mL'],
            'Analgésicos' => ['Dipirona 1 g VO'],
            'Antibióticos' => ['Ciprofloxacino 400 mg EV'],
        ],
    ],
    'exames_bioquimicos' => [
        9001 => [
            'Potássio' => ['valor' => '4,1', 'ref' => '3.5-5.0', 'unidade' => 'mEq/L', 'data_liberacao' => '09/04/2026 07:20', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Sódio' => ['valor' => '138', 'ref' => '135-145', 'unidade' => 'mEq/L', 'data_liberacao' => '09/04/2026 07:20', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Ureia' => ['valor' => '42', 'ref' => '10-50', 'unidade' => 'mg/dL', 'data_liberacao' => '09/04/2026 07:20', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Creatinina' => ['valor' => '0,9', 'ref' => '0.6-1.2', 'unidade' => 'mg/dL', 'data_liberacao' => '09/04/2026 07:20', 'data_coleta' => '09/04/2026', 'historico' => []],
            'PCR' => ['valor' => '7,4', 'ref' => '0-6', 'unidade' => 'mg/dL', 'data_liberacao' => '09/04/2026 07:20', 'data_coleta' => '09/04/2026', 'historico' => []],
        ],
        9002 => [
            'Potássio' => ['valor' => '4,8', 'ref' => '3.5-5.0', 'unidade' => 'mEq/L', 'data_liberacao' => '09/04/2026 07:10', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Sódio' => ['valor' => '136', 'ref' => '135-145', 'unidade' => 'mEq/L', 'data_liberacao' => '09/04/2026 07:10', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Ureia' => ['valor' => '58', 'ref' => '10-50', 'unidade' => 'mg/dL', 'data_liberacao' => '09/04/2026 07:10', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Creatinina' => ['valor' => '1,3', 'ref' => '0.6-1.2', 'unidade' => 'mg/dL', 'data_liberacao' => '09/04/2026 07:10', 'data_coleta' => '09/04/2026', 'historico' => []],
            'PCR' => ['valor' => '3,2', 'ref' => '0-6', 'unidade' => 'mg/dL', 'data_liberacao' => '09/04/2026 07:10', 'data_coleta' => '09/04/2026', 'historico' => []],
        ],
        9003 => [
            'Potássio' => ['valor' => '3,9', 'ref' => '3.5-5.0', 'unidade' => 'mEq/L', 'data_liberacao' => '09/04/2026 08:00', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Sódio' => ['valor' => '140', 'ref' => '135-145', 'unidade' => 'mEq/L', 'data_liberacao' => '09/04/2026 08:00', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Ureia' => ['valor' => '33', 'ref' => '10-50', 'unidade' => 'mg/dL', 'data_liberacao' => '09/04/2026 08:00', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Creatinina' => ['valor' => '0,8', 'ref' => '0.6-1.2', 'unidade' => 'mg/dL', 'data_liberacao' => '09/04/2026 08:00', 'data_coleta' => '09/04/2026', 'historico' => []],
            'PCR' => ['valor' => '4,9', 'ref' => '0-6', 'unidade' => 'mg/dL', 'data_liberacao' => '09/04/2026 08:00', 'data_coleta' => '09/04/2026', 'historico' => []],
        ],
    ],
    'exames_hematologicos' => [
        9001 => [
            'Hemácias' => ['valor' => '4,35', 'ref' => '4.5-5.5', 'unidade' => 'milhoes/mm3', 'data_liberacao' => '09/04/2026 07:20', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Hemoglobina' => ['valor' => '12,8', 'ref' => '13-17', 'unidade' => 'g/dL', 'data_liberacao' => '09/04/2026 07:20', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Hematócrito' => ['valor' => '38,5', 'ref' => '40-45', 'unidade' => '%', 'data_liberacao' => '09/04/2026 07:20', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Leucócitos' => ['valor' => '11800', 'ref' => '4000-10000', 'unidade' => 'mm3', 'data_liberacao' => '09/04/2026 07:20', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Bastonetes' => ['valor' => '3', 'ref' => '0-5', 'unidade' => '%', 'data_liberacao' => '09/04/2026 07:20', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Plaquetas' => ['valor' => '240000', 'ref' => '150.000-400.000', 'unidade' => 'mm3', 'data_liberacao' => '09/04/2026 07:20', 'data_coleta' => '09/04/2026', 'historico' => []],
        ],
        9002 => [
            'Hemácias' => ['valor' => '4,02', 'ref' => '4.5-5.5', 'unidade' => 'milhoes/mm3', 'data_liberacao' => '09/04/2026 07:10', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Hemoglobina' => ['valor' => '11,5', 'ref' => '13-17', 'unidade' => 'g/dL', 'data_liberacao' => '09/04/2026 07:10', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Hematócrito' => ['valor' => '35,0', 'ref' => '40-45', 'unidade' => '%', 'data_liberacao' => '09/04/2026 07:10', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Leucócitos' => ['valor' => '9200', 'ref' => '4000-10000', 'unidade' => 'mm3', 'data_liberacao' => '09/04/2026 07:10', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Bastonetes' => ['valor' => '2', 'ref' => '0-5', 'unidade' => '%', 'data_liberacao' => '09/04/2026 07:10', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Plaquetas' => ['valor' => '210000', 'ref' => '150.000-400.000', 'unidade' => 'mm3', 'data_liberacao' => '09/04/2026 07:10', 'data_coleta' => '09/04/2026', 'historico' => []],
        ],
        9003 => [
            'Hemácias' => ['valor' => '4,66', 'ref' => '4.5-5.5', 'unidade' => 'milhoes/mm3', 'data_liberacao' => '09/04/2026 08:00', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Hemoglobina' => ['valor' => '13,7', 'ref' => '13-17', 'unidade' => 'g/dL', 'data_liberacao' => '09/04/2026 08:00', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Hematócrito' => ['valor' => '41,2', 'ref' => '40-45', 'unidade' => '%', 'data_liberacao' => '09/04/2026 08:00', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Leucócitos' => ['valor' => '8700', 'ref' => '4000-10000', 'unidade' => 'mm3', 'data_liberacao' => '09/04/2026 08:00', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Bastonetes' => ['valor' => '1', 'ref' => '0-5', 'unidade' => '%', 'data_liberacao' => '09/04/2026 08:00', 'data_coleta' => '09/04/2026', 'historico' => []],
            'Plaquetas' => ['valor' => '275000', 'ref' => '150.000-400.000', 'unidade' => 'mm3', 'data_liberacao' => '09/04/2026 08:00', 'data_coleta' => '09/04/2026', 'historico' => []],
        ],
    ],
    'gasometria' => [
        9001 => [
            'tipo' => 'painel',
            'datas' => ['09/04/2026 07:00'],
            'campos' => ['pH', 'PCO2', 'PO2', 'HCO3', 'Saturacao', 'Lactato'],
            'resultados' => [
                'pH' => ['09/04/2026 07:00' => ['valor' => '7,38', 'unidade' => '', 'ref' => '']],
                'PCO2' => ['09/04/2026 07:00' => ['valor' => '39', 'unidade' => 'mmHg', 'ref' => '']],
                'PO2' => ['09/04/2026 07:00' => ['valor' => '82', 'unidade' => 'mmHg', 'ref' => '']],
                'HCO3' => ['09/04/2026 07:00' => ['valor' => '23', 'unidade' => 'mmol/L', 'ref' => '']],
                'Saturacao' => ['09/04/2026 07:00' => ['valor' => '96', 'unidade' => '%', 'ref' => '']],
                'Lactato' => ['09/04/2026 07:00' => ['valor' => '1,6', 'unidade' => 'mmol/L', 'ref' => '']],
            ],
        ],
    ],
    'sinais_vitais' => [
        9001 => [
            'tipo' => 'painel',
            'datas' => ['Ultimas 6h'],
            'campos' => ['Glicemia', 'Temperatura', 'Pressao Art Sistolica (m2br)', 'Pressao Art Diastolica (m2br)', 'Saturacao de O2 (m2br)'],
            'resultados' => [
                'Glicemia' => ['Ultimas 6h' => ['valor' => '118', 'unidade' => 'mg/dL', 'ref' => '']],
                'Temperatura' => ['Ultimas 6h' => ['valor' => '37,1', 'unidade' => 'C', 'ref' => '']],
                'Pressao Art Sistolica (m2br)' => ['Ultimas 6h' => ['valor' => '118', 'unidade' => 'mmHg', 'ref' => '']],
                'Pressao Art Diastolica (m2br)' => ['Ultimas 6h' => ['valor' => '72', 'unidade' => 'mmHg', 'ref' => '']],
                'Saturacao de O2 (m2br)' => ['Ultimas 6h' => ['valor' => '96', 'unidade' => '%', 'ref' => '']],
            ],
        ],
    ],
    'novas_prescricoes' => [
        9001 => [
            '09/04/2026' => [
                ['medicamento' => 'Ceftriaxona 1 g EV', 'data_hora' => '09/04/2026 08:00', 'data_inicio' => '09/04/2026 08:00', 'data_inicio_timestamp' => 1775718000, 'data_validade' => '10/04/2026 07:59'],
            ],
        ],
    ],
    'medicacoes_suspensas' => [
        9001 => [
            '08/04/2026' => [
                ['medicamento' => 'Claritromicina 500 mg EV', 'data_hora' => '08/04/2026 19:00', 'data_coleta' => '08/04/2026 19:00', 'data_coleta_timestamp' => 1775671200, 'tipo_suspensao' => 'Suspenso'],
            ],
        ],
    ],
    'alteracoes_laboratoriais' => [
        9001 => [
            '09/04/2026' => [
                ['exame' => 'PCR', 'valor' => '7,4', 'ref' => '0-6', 'unidade' => 'mg/dL', 'data_coleta' => '09/04/2026 07:20', 'data_coleta_timestamp' => 1775715600],
                ['exame' => 'Leucocitos', 'valor' => '11800', 'ref' => '4000-10000', 'unidade' => 'mm3', 'data_coleta' => '09/04/2026 07:20', 'data_coleta_timestamp' => 1775715600],
            ],
        ],
    ],
    'evolucoes' => [
        9001 => [
            '09/04/2026' => [
                ['texto' => 'Paciente em melhora clinica, mantendo dieta enteral e sem sinais de desconforto respiratorio.', 'texto_completo' => 'Paciente em melhora clinica, mantendo dieta enteral e sem sinais de desconforto respiratorio. Segue em antibiotico com boa resposta e plano de descalonamento em revisao.', 'data_hora' => '09/04/2026 10:30', 'data_evolucao_timestamp' => 1775727000, 'usuario' => 'USUARIO.TESTE', 'tipo' => 'Evolucao Medica', 'cd_pre_med' => 'MOCK-1', 'tp_pre_med' => 'M'],
            ],
        ],
    ],
    'eventos_dispositivos' => [
        9001 => [
            '09/04/2026' => [
                ['dispositivo' => 'Cateter Venoso Central', 'tipo_evento' => 'INSERCAO', 'tipo' => 'dispositivo', 'data_hora' => '09/04/2026 06:00', 'timestamp' => 1775710800, 'dias_uso' => 4, 'documento' => 'MOCK', 'documento_clinico' => 'MOCK'],
            ],
        ],
    ],
];
