require("dotenv").config({ path: require("path").join(__dirname, "..", ".env") });
const express = require("express");
const blockchainClient = require("./blockchainClient");

const app = express();
app.use(express.json());

const HOST = process.env.SERVICE_HOST || "127.0.0.1";
const PORT = Number(process.env.SERVICE_PORT || 3001);
const API_KEY = process.env.SERVICE_API_KEY || "";

function requireApiKey(req, res, next) {
  if (!API_KEY) {
    return next();
  }
  const provided = req.header("X-API-Key");
  if (!provided || provided !== API_KEY) {
    return res.status(401).json({
      success: false,
      error: "UNAUTHORIZED",
      message: "Header X-API-Key tidak valid atau tidak ditemukan.",
    });
  }
  return next();
}

app.use("/api", requireApiKey);

app.get("/api/health", async (_req, res) => {
  const health = await blockchainClient.checkHealth();
  const httpCode = health.rpcConnected ? 200 : 503;
  res.status(httpCode).json({
    success: health.rpcConnected && health.contractDeployed,
    data: health,
  });
});

app.post("/api/transactions", async (req, res) => {
  try {
    const { transactionId, dataHash } = req.body || {};
    const result = await blockchainClient.registerTransaction(transactionId, dataHash);
    return res.status(201).json({
      success: true,
      data: result,
    });
  } catch (error) {
    const statusCode = error.statusCode || (error.code === "CONTRACT_NOT_DEPLOYED" || error.code === "CONTRACT_CODE_MISSING" ? 503 : 500);
    return res.status(statusCode).json({
      success: false,
      error: error.code || "BLOCKCHAIN_REGISTER_ERROR",
      message: error.shortMessage || error.message || "Gagal mencatat transaksi ke blockchain.",
    });
  }
});

app.get("/api/transactions/:transactionId", async (req, res) => {
  try {
    const record = await blockchainClient.getTransaction(req.params.transactionId);
    if (!record) {
      return res.status(404).json({
        success: false,
        error: "NOT_FOUND",
        message: `Transaksi '${req.params.transactionId}' tidak ditemukan pada blockchain.`,
      });
    }
    return res.json({
      success: true,
      data: record,
    });
  } catch (error) {
    const statusCode = error.statusCode || (error.code === "CONTRACT_NOT_DEPLOYED" || error.code === "CONTRACT_CODE_MISSING" ? 503 : 500);
    return res.status(statusCode).json({
      success: false,
      error: error.code || "BLOCKCHAIN_QUERY_ERROR",
      message: error.shortMessage || error.message || "Gagal mengambil data transaksi dari blockchain.",
    });
  }
});

app.get("/api/explorer", async (_req, res) => {
  try {
    const explorer = await blockchainClient.getExplorerRecords();
    return res.json({
      success: true,
      data: explorer,
    });
  } catch (error) {
    const statusCode = error.code === "CONTRACT_NOT_DEPLOYED" || error.code === "CONTRACT_CODE_MISSING" ? 503 : 500;
    return res.status(statusCode).json({
      success: false,
      error: error.code || "BLOCKCHAIN_EXPLORER_ERROR",
      message: error.shortMessage || error.message || "Gagal memuat data Blockchain Explorer.",
    });
  }
});

app.listen(PORT, HOST, () => {
  console.log(`Layanan Blockchain ExpenseProof berjalan di http://${HOST}:${PORT}`);
});
