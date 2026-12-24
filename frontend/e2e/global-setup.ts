import { connect, createServer, type Socket } from 'node:net'

/**
 * Lit E2E_FORWARD (ex. « 5173=frontend:5173,8080=nginx:80 ») et ouvre, pour chaque entrée,
 * un relais TCP du port local vers le service Docker cible. Sans la variable, rien n'est fait.
 */
function parseForwards(value: string): { port: number; host: string; targetPort: number }[] {
  return value
    .split(',')
    .map((entry) => entry.trim())
    .filter((entry) => entry !== '')
    .map((entry) => {
      const match = /^(\d+)=([\w.-]+):(\d+)$/.exec(entry)
      if (match === null) {
        throw new Error(`E2E_FORWARD : entrée invalide « ${entry} » (attendu port=hôte:port)`)
      }
      return { port: Number(match[1]), host: match[2], targetPort: Number(match[3]) }
    })
}

interface Relay {
  port: number
  close: () => Promise<void>
}

function forward(port: number, host: string, targetPort: number): Promise<Relay> {
  // Sockets ouverts (keep-alive, websocket HMR de Vite) : détruits à la fermeture, sinon
  // server.close() attend leur fin et bloque la sortie de Playwright.
  const sockets = new Set<Socket>()
  const track = (socket: Socket): void => {
    sockets.add(socket)
    socket.on('close', () => sockets.delete(socket))
  }

  const server = createServer((client) => {
    const upstream = connect(targetPort, host)
    track(client)
    track(upstream)
    client.pipe(upstream).pipe(client)
    client.on('error', () => upstream.destroy())
    upstream.on('error', () => client.destroy())
  })

  const close = (): Promise<void> =>
    new Promise((resolve) => {
      for (const socket of sockets) {
        socket.destroy()
      }
      server.close(() => resolve())
    })

  return new Promise((resolve, reject) => {
    server.once('error', reject)
    // listen(port) sans hôte écoute sur toutes les interfaces (double pile) : le navigateur peut
    // résoudre « localhost » en ::1 comme en 127.0.0.1. Sans risque, le relais ne sert que dans
    // le conteneur du service playwright.
    server.listen(port, () => resolve({ port, close }))
  })
}

export default async function globalSetup(): Promise<() => Promise<void>> {
  const forwards = parseForwards(process.env.E2E_FORWARD ?? '')
  const results = await Promise.allSettled(
    forwards.map(({ port, host, targetPort }) => forward(port, host, targetPort)),
  )

  const relays = results.flatMap((result) => (result.status === 'fulfilled' ? [result.value] : []))
  const closeAll = async (): Promise<void> => {
    await Promise.all(relays.map((relay) => relay.close()))
  }

  const failedPorts = results.flatMap((result, index) =>
    result.status === 'rejected' ? [forwards[index].port] : [],
  )
  if (failedPorts.length > 0) {
    await closeAll()
    throw new Error(
      `E2E_FORWARD : impossible d'écouter sur le port ${failedPorts.join(', ')} (port déjà utilisé ?) ; ` +
        'cette variable ne sert que dans le service Docker playwright (make e2e).',
    )
  }

  return closeAll
}
