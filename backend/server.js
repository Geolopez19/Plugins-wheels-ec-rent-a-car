require('dotenv').config();
const express = require('express');
const axios = require('axios');
const cors = require('cors');
const nodemailer = require('nodemailer');

const app = express();
app.use(express.json());
app.use(express.urlencoded({ extended: true }));
app.use(cors());

// LOGGING STORE
const REQUEST_LOGS = [];
const MAX_LOGS = 50;

// LOGGING MIDDLEWARE
app.use((req, res, next) => {
    if (req.path.startsWith('/dev/')) return next(); // Don't log panel requests

    const logEntry = {
        id: Date.now().toString(36) + Math.random().toString(36).substr(2),
        timestamp: new Date().toISOString(),
        method: req.method,
        path: req.path,
        query: req.query,
        body: req.body,
        response: null,
        status: null,
        duration: 0
    };
    const start = Date.now();

    // Capture Response
    const originalJson = res.json;
    res.json = function (body) {
        logEntry.response = body;
        logEntry.status = res.statusCode || 200;
        logEntry.duration = Date.now() - start;
        REQUEST_LOGS.unshift(logEntry);
        if (REQUEST_LOGS.length > MAX_LOGS) REQUEST_LOGS.pop();
        return originalJson.call(this, body);
    };

    next();
});

// CONFIG
const PORT = process.env.PORT || 3002;
const API_TOKEN = process.env.API_TOKEN;
const WHEELSYS_ACCOUNT = process.env.WHEELSYS_ACCOUNT || '10568';
const LINK_CODE = process.env.WHEELSYS_LINK_CODE;
const AGENT_CODE = process.env.WHEELSYS_AGENT_CODE;

// SMTP TRANSPORTER (Office 365)
const transporter = nodemailer.createTransport({
    host: process.env.SMTP_HOST || 'smtp.office365.com',
    port: process.env.SMTP_PORT || 587,
    secure: false, // true for 465, false for other ports
    auth: {
        user: process.env.SMTP_USER,
        pass: process.env.SMTP_PASS,
    },
    tls: {
        ciphers: 'SSLv3'
    }
});

// MIDDLEWARE: Check Token
function checkToken(req, res, next) {
    const token = req.headers['x-api-token'];

    if (!token) {
        return res.status(401).json({ error: 'Unauthorized: Missing API Token' });
    }

    if (token !== API_TOKEN) {
        return res.status(403).json({ error: 'Forbidden: Invalid API Token' });
    }

    next();
}

// 0. PING ENDPOINT
app.all('/api/ping', (req, res) => {
    res.json({ status: 'ok', message: 'Wheels Backend is Reachable', timestamp: new Date() });
});

// 1. PROXY ENDPOINT
app.all('/api/proxy/:endpoint', checkToken, async (req, res) => {
    const endpointType = req.params.endpoint; // groups, stations, price-quote, etc.
    const method = req.method;
    const body = req.body;
    const query = req.query;

    if (!endpointType) {
        return res.status(400).json({ error: 'Bad Request: Missing endpoint type' });
    }

    try {
        // Construct Wheelsys URL
        // Base: https://endpoint.wheelsys.io/10568/link/v3/{TYPE}_{LINKCODE}.html
        const baseUrl = `https://endpoint.wheelsys.io/${WHEELSYS_ACCOUNT}/link/v3/`;
        const fullUrl = `${baseUrl}${endpointType}_${LINK_CODE}.html`;

        // Add Agent Code & Format
        const params = { ...query, agent: AGENT_CODE, format: 'json' };

        console.log(`[PROXY] ${method} ${fullUrl}`, params);

        let response;
        if (method === 'GET') {
            response = await axios.get(fullUrl, { params });
        } else if (method === 'POST') {
            response = await axios.post(fullUrl, null, { params: { ...params, ...body } });
        } else {
            return res.status(405).json({ error: 'Method Not Allowed' });
        }

        // Forward successful response with 200 (or upstream status if available, usually 200)
        res.status(response.status || 200).json(response.data);

    } catch (error) {
        console.error('[PROXY ERROR]', error.toJSON ? error.toJSON() : error.message);

        if (error.response) {
            // Upstream (Wheels) returned a non-2xx status
            // Forward the upstream status code (e.g., 400, 404, 500)
            // But if it's a 5xx from upstream, we should potentially treat it as 502 Bad Gateway
            const status = error.response.status;
            if (status >= 500) {
                res.status(502).json({ error: 'Bad Gateway: Upstream Error', details: error.response.data });
            } else {
                res.status(status).json(error.response.data);
            }
        } else if (error.request) {
            // Request made but no response received (Timeout)
            res.status(504).json({ error: 'Gateway Timeout: No response from upstream' });
        } else {
            // Something happened in setting up the request
            res.status(500).json({ error: 'Internal Server Error: Proxy Configuration Failed' });
        }
    }
});

// 2. EMAIL ENDPOINT
app.post('/api/send-email', checkToken, async (req, res) => {
    const { to, subject, body, is_htm } = req.body;

    if (!to || !subject || !body) {
        return res.status(400).json({ error: 'Bad Request: Missing required fields (to, subject, body)' });
    }

    try {
        const info = await transporter.sendMail({
            from: process.env.SMTP_FROM,
            to: to,
            subject: subject,
            html: body
        });

        console.log('[EMAIL SENT]', info.messageId);
        // 200 OK or 202 Accepted if we were doing this async queue
        res.status(200).json({ success: true, messageId: info.messageId });

    } catch (error) {
        console.error('[EMAIL ERROR]', error);
        // Distinguish between configuration errors (500) and connection errors (502/504) if possible,
        // but for now 500 is generally appropriate for SMTP failure unless it's strictly upstream timeout.
        res.status(500).json({ error: 'Internal Server Error: Email Delivery Failed', details: error.message });
    }
});

// 3. DEV PANEL ROUTES
app.get('/dev/panel', (req, res) => {
    const token = req.query.token;
    if (token !== API_TOKEN) return res.status(403).send('<h1>Unauthorized</h1><p>Missing or invalid token. format: /dev/panel?token=YOUR_API_TOKEN</p>');
    res.send(panelHtml);
});

app.get('/dev/api/logs', (req, res) => {
    const token = req.headers['x-api-token'] || req.query.token;
    if (token !== API_TOKEN) return res.status(403).json({ error: 'Unauthorized' });
    res.json(REQUEST_LOGS);
});

app.post('/dev/api/clear', (req, res) => {
    const token = req.headers['x-api-token'] || req.query.token;
    if (token !== API_TOKEN) return res.status(403).json({ error: 'Unauthorized' });
    REQUEST_LOGS.length = 0;
    res.json({ success: true });
});

// DASHBOARD HTML TEMPLATE
const panelHtml = `
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wheels Backend Dev Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .json-pre { white-space: pre-wrap; word-break: break-all; font-size: 0.85em; max-height: 300px; overflow-y: auto; background: #f4f6f8; padding: 10px; border-radius: 6px; }
        .collapse-content { display: none; }
        .collapse-content.show { display: block; }
    </style>
</head>
<body class="bg-gray-100 text-gray-800 font-sans">
    <div class="max-w-7xl mx-auto p-6">
        <header class="flex justify-between items-center mb-8 bg-white p-6 rounded-lg shadow-sm">
            <div>
                <h1 class="text-2xl font-bold text-blue-900">Wheels Backend Dev Panel</h1>
                <p class="text-sm text-gray-500">Live Traffic Monitor • <span id="status-indicator" class="text-green-500 font-bold">● Live</span></p>
            </div>
            <div class="flex gap-4">
                <button onclick="fetchLogs()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded shadow transition">Refrescar</button>
                <button onclick="clearLogs()" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded shadow transition">Limpiar Logs</button>
            </div>
        </header>

        <main>
            <div class="bg-white rounded-lg shadow overflow-hidden">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hora</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Método</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Endpoint</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Duración</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Detalles</th>
                        </tr>
                    </thead>
                    <tbody id="logs-body" class="bg-white divide-y divide-gray-200">
                        <!-- Logs will be injected here -->
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    <!-- Modal for Details -->
    <div id="detail-modal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-lg shadow-xl w-full max-w-4xl max-h-[90vh] overflow-hidden flex flex-col">
            <div class="p-4 border-b flex justify-between items-center bg-gray-50">
                <h3 class="text-lg font-bold">Detalle de Petición</h3>
                <button onclick="closeModal()" class="text-gray-500 hover:text-gray-700 text-2xl">&times;</button>
            </div>
            <div class="p-6 overflow-y-auto" id="modal-content">
                <!-- Content -->
            </div>
        </div>
    </div>

    <script>
        const API_TOKEN = new URLSearchParams(window.location.search).get('token');
        
        async function fetchLogs() {
            try {
                const res = await fetch('/dev/api/logs?token=' + API_TOKEN);
                if (!res.ok) throw new Error('Unauthorized');
                const logs = await res.json();
                renderLogs(logs);
            } catch (e) {
                console.error(e);
                document.getElementById('status-indicator').className = 'text-red-500 font-bold';
                document.getElementById('status-indicator').innerText = '● Error / Auth Failed';
            }
        }

        async function clearLogs() {
            if(!confirm('¿Borrar historial?')) return;
            await fetch('/dev/api/clear?token=' + API_TOKEN, { method: 'POST' });
            fetchLogs();
        }

        function renderLogs(logs) {
            const tbody = document.getElementById('logs-body');
            tbody.innerHTML = '';
            
            logs.forEach(log => {
                const tr = document.createElement('tr');
                tr.className = 'hover:bg-gray-50 transition';
                
                const statusColor = log.status >= 500 ? 'text-red-600 font-bold' : (log.status >= 400 ? 'text-orange-600 font-bold' : 'text-green-600');
                const methodColor = log.method === 'POST' ? 'bg-blue-100 text-blue-800' : 'bg-gray-100 text-gray-800';

                tr.innerHTML = \`
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">\${new Date(log.timestamp).toLocaleTimeString()}</td>
                    <td class="px-6 py-4 whitespace-nowrap"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full \${methodColor}">\${log.method}</span></td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-mono">\${log.path}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm \${statusColor}">\${log.status}</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">\${log.duration}ms</td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm text-blue-600 hover:text-blue-900 cursor-pointer font-medium" onclick='showDetails(\${JSON.stringify(log)})'>Ver JSON</td>
                \`;
                tbody.appendChild(tr);
            });
        }

        function showDetails(log) {
            const modal = document.getElementById('detail-modal');
            const content = document.getElementById('modal-content');
            
            content.innerHTML = \`
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <h4 class="font-bold text-gray-700 mb-2">Request Body</h4>
                        <pre class="json-pre">\${JSON.stringify(log.body, null, 2)}</pre>
                        <h4 class="font-bold text-gray-700 mt-4 mb-2">Query Params</h4>
                        <pre class="json-pre">\${JSON.stringify(log.query, null, 2)}</pre>
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-700 mb-2">Response Data</h4>
                        <pre class="json-pre">\${JSON.stringify(log.response, null, 2)}</pre>
                    </div>
                </div>
            \`;
            
            modal.classList.remove('hidden');
        }

        function closeModal() {
            document.getElementById('detail-modal').classList.add('hidden');
        }

        // Auto Refresh
        fetchLogs();
        setInterval(fetchLogs, 5000);
    </script>
</body>
</html>
`;

app.listen(PORT, () => {
    console.log(`Wheels Connect Backend running on port ${PORT}`);
    console.log(`Dev Panel available at http://localhost:${PORT}/dev/panel?token=${API_TOKEN}`);
});
