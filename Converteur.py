import pandas as pd
from sqlalchemy import create_engine

# Lire le fichier Excel
df = pd.read_excel(r'C:/Users/moham/Downloads/BASES PIECES DETACHEES22 Local.xlsx')

# Renommer les colonnes pour qu'elles correspondent à celles de la table SQL
df = df.rename(columns={
    'Numérotation': 'num_order',
    'DATE': 'date_depense',
    'CAMION & MATERIELS': 'camion_materiel',
    'TYPE': 'type_equipement',
    'DESIGNATION': 'designation',
    'QUANTITE': 'quantite',
    'PRIX': 'prix_unitaire',
    'MONTANT': 'montant_total',
    'FOURNISSEURS': 'fournisseur_nom'
})

# Supprimer les colonnes inutiles (Unnamed)
df = df.drop(columns=[col for col in df.columns if 'Unnamed' in col])
# Filtrer les lignes qui sont principalement vides ou NULL
df = df.dropna(subset=['designation'], how='all')
df = df[df['quantite'] > 0]
# Convertir les types de données
df['date_depense'] = pd.to_datetime(df['date_depense'], errors='coerce').dt.date
df['quantite'] = pd.to_numeric(df['quantite'], errors='coerce').fillna(0).astype(int)
df['prix_unitaire'] = pd.to_numeric(df['prix_unitaire'], errors='coerce').fillna(0)
df['montant_total'] = pd.to_numeric(df['montant_total'], errors='coerce').fillna(0)

# Connexion à la base de données MySQL
db_username = 'root'
db_password = ''
db_host = 'localhost'
db_name = 'gestion_ap'

connection_string = f'mysql+pymysql://{db_username}:{db_password}@{db_host}/{db_name}'
engine = create_engine(connection_string)

# Insérer les données dans la base de données
df.to_sql('pieces_detachees', con=engine, if_exists='append', index=False)

print("Les données ont été importées avec succès dans la base de données.")
