// Script de migração manual (alternativa ao Docker init)
const { Pool } = require('pg')
const fs = require('fs')
const path = require('path')

async function migrate() {
  const pool = new Pool({ connectionString: process.env.DATABASE_URL })

  try {
    console.log('Conectando ao banco de dados...')
    const client = await pool.connect()

    const schemaPath = path.join(__dirname, 'schema.sql')
    const seedPath = path.join(__dirname, 'seed.sql')

    console.log('Executando schema...')
    const schema = fs.readFileSync(schemaPath, 'utf8')
    await client.query(schema)
    console.log('Schema aplicado com sucesso!')

    console.log('Executando seed...')
    const seed = fs.readFileSync(seedPath, 'utf8')
    await client.query(seed)
    console.log('Seed aplicado com sucesso!')

    client.release()
    console.log('\nMigração concluída! Usuário padrão criado:')
    console.log('  Login: admin')
    console.log('  Senha: Igreja2026')
  } catch (err) {
    console.error('Erro na migração:', err)
    process.exit(1)
  } finally {
    await pool.end()
  }
}

migrate()
