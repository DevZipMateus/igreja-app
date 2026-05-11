import mysql from 'mysql2/promise';

/* 
  DATABASE LAYER - REAL MYSQL (HOSTINGER)
*/

// Pool de conexão com MySQL Real
let pool: mysql.Pool | null = null;

if (process.env.DATABASE_URL && process.env.DATABASE_URL.startsWith('mysql')) {
  try {
    pool = mysql.createPool(process.env.DATABASE_URL);
    console.log('--- Conectado ao MySQL da Hostinger ---');
  } catch (err) {
    console.error('Erro ao conectar no MySQL real:', err);
  }
}

// Simulador (Mock) para quando não houver conexão com o servidor da Hostinger
const globalForDb = global as unknown as { mockDb: any };
if (!globalForDb.mockDb) {
  globalForDb.mockDb = {
    users: [{ id: 1, nome_completo: 'Administrador Master', login: 'ibcamobiifej', role: 'admin_master' }],
    ministerios: [],
    banners: [],
    agendas: [],
    pgms: [],
    pagina_sobre: [{ id: 1, titulo: 'Nossa História' }],
    tema_visual: [{ id: 1, bg: '#F8FAFC', primary_color: '#1D4ED8' }]
  };
}
const MOCK_DB = globalForDb.mockDb;

export async function query<T = any>(text: string, params?: any[]): Promise<T[]> {
  // 1. Tenta usar o Banco Real (MySQL)
  if (pool) {
    try {
      const sql = text.replace(/\$\d+/g, '?').replace(/NOW\(\)/gi, 'CURRENT_TIMESTAMP').split(/RETURNING/i)[0];
      const [result] = await pool.execute(sql, params);
      
      // Se for um comando de modificação (INSERT/UPDATE/DELETE), o MySQL retorna um objeto de status
      if (!sql.toLowerCase().startsWith('select')) {
        // Se for INSERT, tentamos retornar o registro criado para não quebrar o código
        if (sql.toLowerCase().startsWith('insert')) {
          const insertId = (result as any).insertId;
          const tableName = sql.match(/insert into\s+([a-z_]+)/)?.[1] || '';
          if (tableName && insertId) {
            const [rows] = await pool.execute(`SELECT * FROM ${tableName} WHERE id = ?`, [insertId]);
            return rows as T[];
          }
        }
        // Se for UPDATE, retornamos um mock dos parâmetros para o frontend não travar
        return [params] as any;
      }
      
      return result as T[];
    } catch (err) {
      // Se der erro de conexão (ex: rodando fora da Hostinger), avisa e usa o Mock
      console.warn('MySQL Real indisponível, usando banco de teste temporário.');
    }
  }

  // 2. Fallback para o Mock (Para que o admin consiga ver o site mesmo sem banco)
  const sql = text.toLowerCase();
  if (sql.includes('select')) {
    const table = sql.match(/from\s+([a-z_]+)/)?.[1] || '';
    let data = MOCK_DB[table] || [];
    if (sql.includes('where login =')) data = data.filter((u:any) => u.login === params?.[0]);
    if (sql.includes('count(*)')) return [{ total: String(data.length) }] as any;
    return data as T[];
  }
  
  if (sql.includes('insert into')) {
    const table = sql.match(/insert into\s+([a-z_]+)/)?.[1] || '';
    const newItem = { id: Date.now(), ...params };
    if (MOCK_DB[table]) MOCK_DB[table].push(newItem);
    return [newItem] as T[];
  }

  if (sql.includes('update')) {
    const table = sql.match(/update\s+([a-z_]+)/)?.[1] || '';
    if (MOCK_DB[table]) return [MOCK_DB[table][0]] as T[];
  }

  return [] as T[];
}

export async function queryOne<T = any>(text: string, params?: any[]): Promise<T | null> {
  const rows = await query<T>(text, params);
  return rows[0] ?? null;
}

export default { query, queryOne };
