import unittest

from worker import business_franchise_topic, eligible_headline, intake


class BusinessFranchiseNicheTests(unittest.TestCase):
    def test_rejects_entertainment_franchises(self):
        stories = [
            ('Capcom Umumkan Rilis Mega Man: Dual Override untuk Berbagai Platform',
             'Game Mega Man akan hadir di PS5 dan Xbox.'),
            ('Scream 2: Kembali Mengejutkan Penonton',
             'Film horor ini menjadi bagian dari waralaba Scream.'),
            ('Dune: Part Three Dirilis pada 18 Desember',
             'Film Dune mengadaptasi novel dan melanjutkan waralaba film.'),
            ('Film-film 2027 yang Menarik Perhatian',
             'Film waralaba Netflix dan berbagai animasi.'),
            ('Bintang Dune Part Three Buka Peluang Lanjutkan Waralaba',
             'Aktor membahas film Dune dan kemungkinan sekuel.'),
        ]
        for title, content in stories:
            with self.subTest(title=title):
                self.assertFalse(business_franchise_topic(title, content))

    def test_accepts_franchise_business_with_or_without_keyword_in_title(self):
        stories = [
            ('Momoyo Perluas Jaringan Bisnis di Seluruh Indonesia',
             'Waralaba es krim Momoyo memperluas gerai dan mendukung mitra usaha.'),
            ('Gerai Almaz Berguguran Jadi Alarm Risiko Ekspansif Franchise Berbasis Tren',
             'Pengamat waralaba usaha menilai risiko bagi mitra dan operasional gerai.'),
            ('Mini Chicken Stick Tawarkan Kemitraan Bisnis Camilan Berbahan Dasar Ayam',
             'Usaha kuliner ini menawarkan paket kemitraan kepada calon mitra.'),
        ]
        for title, content in stories:
            with self.subTest(title=title):
                self.assertTrue(eligible_headline(title))
                self.assertTrue(business_franchise_topic(title, content))

    def test_holds_off_topic_draft_before_network_request(self):
        with self.assertRaisesRegex(ValueError, 'di luar waralaba usaha'):
            intake({}, 'POST', json={
                'title': 'Dune: Part Three Dirilis pada 18 Desember',
                'content': '<p>Film tersebut merupakan bagian dari waralaba Dune.</p>',
            })


if __name__ == '__main__':
    unittest.main()
