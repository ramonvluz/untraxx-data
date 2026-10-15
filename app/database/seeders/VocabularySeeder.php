<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VocabularySeeder extends Seeder
{
    // IDs fixos: a chave é estável; reexecutar não sobrescreve nomes editados.
    private const VALUES = [
        'agent_types' => [
            'ATP-01M50GJCMM256AFN6R6XFEB286' => 'Pessoa',
            'ATP-01M50GJCMM256AFN6R6XFEB287' => 'Identidade artística',
            'ATP-01M50GJCMNCANA756Z8DYAX79D' => 'Grupo artístico',
            'ATP-01M50GJCMNCANA756Z8DYAX79E' => 'Coletivo',
            'ATP-01M50GJCMNCANA756Z8DYAX79F' => 'Organização',
        ],
        'languages' => [
            'LNG-01M50GJCMNCANA756Z8DYAX79G' => 'Música',
            'LNG-01M50GJCMNCANA756Z8DYAX79H' => 'Performance',
            'LNG-01M50GJCMNCANA756Z8DYAX79J' => 'Artes visuais',
            'LNG-01M50GJCMNCANA756Z8DYAX79K' => 'Registro',
            'LNG-01M50GJCMNCANA756Z8DYAX79M' => 'Iluminação',
            'LNG-01M50GJCMNCANA756Z8DYAX79N' => 'Produção cultural',
            'LNG-01M50GJCMNCANA756Z8DYAX79P' => 'Curadoria',
            'LNG-01M50GJCMNCANA756Z8DYAX79Q' => 'Pesquisa',
        ],
        'membership_roles' => [
            'MRO-01M50GJCMNCANA756Z8DYAX79R' => 'Fundador',
            'MRO-01M50GJCMNCANA756Z8DYAX79S' => 'Cofundador',
            'MRO-01M50GJCMNCANA756Z8DYAX79T' => 'Residente',
        ],
        'categories' => [
            'CAT-01M50GJCMNCANA756Z8DYAX79V' => 'Festa',
            'CAT-01M50GJCMNCANA756Z8DYAX79W' => 'Encontro',
            'CAT-01M50GJCMNCANA756Z8DYAX79X' => 'Formação',
            'CAT-01M50GJCMNCANA756Z8DYAX79Y' => 'Pesquisa',
            'CAT-01M50GJCMNCANA756Z8DYAX79Z' => 'Sessão',
            'CAT-01M50GJCMNCANA756Z8DYAX7A0' => 'Carnaval',
            'CAT-01M50GJCMNCANA756Z8DYAX7A1' => 'Ocupação',
            'CAT-01M50GJCMNCANA756Z8DYAX7A2' => 'Colaboração',
            'CAT-01M50GJCMNCANA756Z8DYAX7A3' => 'Programa',
        ],
        'roles' => [
            'ROL-01M50GJCMNCANA756Z8DYAX7A4' => 'DJ',
            'ROL-01M50GJCMNCANA756Z8DYAX7A5' => 'Live act',
            'ROL-01M50GJCMNCANA756Z8DYAX7A6' => 'Performance',
            'ROL-01M50GJCMNCANA756Z8DYAX7A7' => 'VJ',
            'ROL-01M50GJCMNCANA756Z8DYAX7A8' => 'Artista visual',
            'ROL-01M50GJCMNCANA756Z8DYAX7A9' => 'Fotografia',
            'ROL-01M50GJCMNCANA756Z8DYAX7AA' => 'Vídeo',
            'ROL-01M50GJCMNCANA756Z8DYAX7AB' => 'Iluminação',
            'ROL-01M50GJCMNCANA756Z8DYAX7AC' => 'Produção',
            'ROL-01M50GJCMNCANA756Z8DYAX7AD' => 'Produção executiva',
            'ROL-01M50GJCMNCANA756Z8DYAX7AE' => 'Curadoria',
            'ROL-01M50GJCMPGSZQK1MGEF7J1254' => 'Direção artística',
            'ROL-01M50GJCMPGSZQK1MGEF7J1255' => 'Pesquisa',
            'ROL-01M50GJCMPGSZQK1MGEF7J1256' => 'Mediação',
            'ROL-01M50GJCMPGSZQK1MGEF7J1257' => 'Facilitador(a)',
            'ROL-01M50GJCMPGSZQK1MGEF7J1258' => 'Palestrante',
            'ROL-01M50GJCMPGSZQK1MGEF7J1259' => 'Expositor(a)',
            'ROL-01M50GJCMPGSZQK1MGEF7J125A' => 'Convidado(a)',
        ],
        'occurrence_formats' => [
            'OFM-01M50GJCMPGSZQK1MGEF7J125B' => 'Presencial',
            'OFM-01M50GJCMPGSZQK1MGEF7J125C' => 'Online',
            'OFM-01M50GJCMPGSZQK1MGEF7J125D' => 'Híbrido',
        ],
        'link_types' => [
            'LTP-01M50GJCMPGSZQK1MGEF7J125E' => 'Site',
            'LTP-01M50GJCMPGSZQK1MGEF7J125F' => 'Instagram',
            'LTP-01M50GJCMPGSZQK1MGEF7J125G' => 'SoundCloud',
            'LTP-01M50GJCMPGSZQK1MGEF7J125H' => 'Spotify',
            'LTP-01M50GJCMPGSZQK1MGEF7J125J' => 'YouTube',
            'LTP-01M50GJCMPGSZQK1MGEF7J125K' => 'Bandcamp',
            'LTP-01M50GJCMPGSZQK1MGEF7J125M' => 'TikTok',
            'LTP-01M50GJCMPGSZQK1MGEF7J125N' => 'LinkedIn',
            'LTP-01M50GJCMPGSZQK1MGEF7J125P' => 'Resident Advisor',
            'LTP-01M50GJCMPGSZQK1MGEF7J125Q' => 'Ingressos',
            'LTP-01M50GJCMPGSZQK1MGEF7J125R' => 'Página do evento',
            'LTP-01M50GJCMPGSZQK1MGEF7J125S' => 'Outro',
            'LTP-01M50GJCMPGSZQK1MGEF7J125T' => 'Acervo',
        ],
        'place_types' => [
            'PLT-01M50GJCMPGSZQK1MGEF7J125V' => 'Casa de shows / clube',
            'PLT-01M50GJCMPGSZQK1MGEF7J125W' => 'Bar',
            'PLT-01M50GJCMPGSZQK1MGEF7J125X' => 'Galeria / espaço cultural',
            'PLT-01M50GJCMPGSZQK1MGEF7J125Y' => 'Espaço público',
            'PLT-01M50GJCMPGSZQK1MGEF7J125Z' => 'Centro cultural / instituição',
            'PLT-01M50GJCMPGSZQK1MGEF7J1260' => 'Espaço independente',
            'PLT-01M50GJCMPGSZQK1MGEF7J1261' => 'Espaço comercial',
            'PLT-01M50GJCMPGSZQK1MGEF7J1262' => 'Residência / espaço privado',
            'PLT-01M50GJCMPGSZQK1MGEF7J1263' => 'Cidade / território',
            'PLT-01M50GJCMPGSZQK1MGEF7J1264' => 'Outro',
        ],
    ];

    public function run(): void
    {
        foreach (self::VALUES as $table => $values) {
            foreach ($values as $id => $name) {
                DB::table($table)->insertOrIgnore(['id' => $id, 'name' => $name]);
            }
        }
    }
}
