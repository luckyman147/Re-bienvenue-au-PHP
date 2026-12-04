-- Fictional demo data only. Real users are created with bin/create-user.php.
INSERT INTO companies (id, name, sector, city, postal_code, programs, notes) VALUES
(1, 'Sodimat 93', 'Logistique et manutention', 'Aulnay-sous-Bois', '93600', 'BTS Maintenance des systèmes', 'Partenaire historique depuis 2022.'),
(2, 'Logipack', 'Emballage industriel', 'Le Bourget', '93350', 'BTS CPRP', 'Atelier proche RER B.'),
(3, 'Duval Mécanique', 'Usinage de précision', 'Dugny', '93440', 'BTS CPRP, Bac Pro TRPM', 'Contact réactif par téléphone.'),
(4, 'Réseaux Aubervilliers', 'Infrastructure IT', 'Aubervilliers', '93300', 'BTS SIO SISR, BTS SIO SLAM', 'Recherche deux apprentis chaque année.');

SELECT setval('companies_id_seq', 4);

INSERT INTO contacts (company_id, full_name, role_title, email, phone, is_primary) VALUES
(1, 'Marc Delacroix', 'Responsable maintenance', 'm.delacroix@sodimat93.example', '01 48 00 00 01', true),
(2, 'Claire Moreau', 'Directrice de site', 'c.moreau@logipack.example', '01 48 00 00 02', true),
(3, 'Henri Duval', 'Gérant', 'h.duval@duval-meca.example', '01 48 00 00 03', true),
(4, 'Samira Benali', 'Responsable systèmes', 's.benali@reseaux-aubervilliers.example', '01 48 00 00 04', true);

INSERT INTO hosted_students (company_id, student_initials, program, contract_type, started_on) VALUES
(1, 'K.B.', 'BTS Maintenance des systèmes', 'apprenticeship', CURRENT_DATE - INTERVAL '14 months'),
(2, 'L.M.', 'BTS CPRP', 'internship', CURRENT_DATE - INTERVAL '8 months'),
(3, 'A.T.', 'BTS CPRP', 'apprenticeship', CURRENT_DATE - INTERVAL '4 months'),
(4, 'Y.R.', 'BTS SIO SISR', 'apprenticeship', CURRENT_DATE - INTERVAL '3 months');

INSERT INTO interactions (company_id, kind, occurred_on, summary, next_action) VALUES
(1, 'call', CURRENT_DATE - INTERVAL '220 days', 'Point de suivi mi-parcours avec le tuteur.', 'Rappeler pour la rentrée prochaine'),
(2, 'visit', CURRENT_DATE - INTERVAL '200 days', 'Visite de fin de stage.', 'Proposer un apprenti'),
(3, 'call', CURRENT_DATE - INTERVAL '20 days', 'Échange sur les besoins d''usinage.', ''),
(4, 'email', CURRENT_DATE - INTERVAL '10 days', 'Confirmation de l''accueil en alternance.', '');

INSERT INTO tax_payments (company_id, year, amount_eur, paid_on, notes) VALUES
(3, EXTRACT(YEAR FROM CURRENT_DATE)::integer, 1850.00, CURRENT_DATE - INTERVAL '30 days', 'Versement Soltéa confirmé.');

INSERT INTO offers (company_id, title, program, contract_type, description, received_on, status) VALUES
(3, 'Apprenti usinage commande numérique', 'BTS CPRP', 'apprenticeship', 'Poste sur fraiseuse 5 axes, encadrement par chef d''atelier.', CURRENT_DATE - INTERVAL '6 days', 'open'),
(4, 'Technicien support et réseau', 'BTS SIO SISR', 'apprenticeship', 'Administration parc Windows/Linux et réseaux locaux.', CURRENT_DATE - INTERVAL '1 day', 'open');

INSERT INTO seeking_students (initials, program, commute_note, status) VALUES
('N.D.', 'BTS CPRP', 'Le Bourget, RER B', 'seeking'),
('S.K.', 'BTS CPRP', 'Dugny, bus 133', 'seeking'),
('M.A.', 'BTS SIO SISR', 'Aulnay-sous-Bois, RER B', 'seeking'),
('T.L.', 'BTS SIO SLAM', 'Drancy, T11', 'interview'),
('R.B.', 'BTS Maintenance des systèmes', 'Blanc-Mesnil', 'seeking');
