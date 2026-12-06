-- public.gateaux definition

-- Drop table

-- DROP TABLE public.gateaux;

CREATE TABLE public.gateaux (
	id int4 GENERATED ALWAYS AS IDENTITY NOT NULL,
	nom varchar NOT NULL,
	prix float4 NOT NULL,
	image varchar DEFAULT 'default.jpg'::character varying NOT NULL,
	CONSTRAINT gateaux_pk PRIMARY KEY (id)
);



INSERT INTO public.gateaux (nom,prix,image) VALUES
	 ('Éclair au chocolat',2.5,'eclair.jpg'),
	 ('Tarte aux pommes',3.2,'tarte_pommes.jpg'),
	 ('Mille-feuille',3.8,'millefeuille.jpg'),
	 ('Fondant au chocolat',4.0,'fondant.jpg'),
	 ('Cheesecake',4.5,'cheesecake.jpg'),
	 ('Paris-Brest',4.2,'paris_brest.jpg'),
	 ('Opéra',4.8,'opera.jpg'),
	 ('Tarte au citron',3.9,'tarte_citron.jpg'),
	 ('Forêt-Noire',5.2,'foret_noire.jpg'),
	 ('Macaron framboise',1.8,'macaron_framboise.jpg');
