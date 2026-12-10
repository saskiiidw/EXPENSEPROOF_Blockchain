const fs = require("fs");
const path = require("path");
const { ethers } = require("ethers");

const DEPLOYED_CONTRACT_PATH = path.join(__dirname, "deployed-contract.json");

function normalizeBytes32Hash(rawHash) {
  if (typeof rawHash !== "string") {
    throw new Error("dataHash tidak valid: harus berupa string heksadesimal.");
  }
  const trimmed = rawHash.trim().toLowerCase();
  const prefixed = trimmed.startsWith("0x") ? trimmed : `0x${trimmed}`;
  if (!/^0x[0-9a-f]{64}$/.test(prefixed)) {
    throw new Error("dataHash tidak valid: harus berupa hash SHA-256 heksadesimal 32-byte.");
  }
  return prefixed;
}

function loadDeploymentArtifact() {
  if (!fs.existsSync(DEPLOYED_CONTRACT_PATH)) {
    return null;
  }
  const raw = fs.readFileSync(DEPLOYED_CONTRACT_PATH, "utf8");
  return JSON.parse(raw);
}

function getRpcUrl() {
  return process.env.HARDHAT_RPC_URL || "http://127.0.0.1:8545";
}

function getProvider() {
  return new ethers.JsonRpcProvider(getRpcUrl());
}

function getWallet(provider) {
  const privateKey = process.env.REGISTRAR_PRIVATE_KEY;
  if (!privateKey) {
    throw new Error("REGISTRAR_PRIVATE_KEY belum dikonfigurasi pada file blockchain/.env.");
  }
  return new ethers.Wallet(privateKey, provider);
}

async function getContract(withSigner = false) {
  const artifact = loadDeploymentArtifact();
  if (!artifact || !artifact.contractAddress || !artifact.abi) {
    const err = new Error("Smart contract belum dideploy (file deployed-contract.json tidak ditemukan).");
    err.code = "CONTRACT_NOT_DEPLOYED";
    throw err;
  }

  const provider = getProvider();
  const code = await provider.getCode(artifact.contractAddress);
  if (!code || code === "0x") {
    const err = new Error(
      `Bytecode kontrak tidak ditemukan pada alamat ${artifact.contractAddress}. Node Hardhat mungkin baru di-restart dan perlu deploy ulang.`
    );
    err.code = "CONTRACT_CODE_MISSING";
    throw err;
  }

  const runner = withSigner ? getWallet(provider) : provider;
  const contract = new ethers.Contract(artifact.contractAddress, artifact.abi, runner);
  return { contract, provider, artifact };
}

async function checkHealth() {
  const rpcUrl = getRpcUrl();
  const artifact = loadDeploymentArtifact();

  try {
    const provider = getProvider();
    const network = await provider.getNetwork();
    const blockNumber = await provider.getBlockNumber();

    let contractDeployed = false;
    let totalOnChain = 0;

    if (artifact && artifact.contractAddress && artifact.abi) {
      const code = await provider.getCode(artifact.contractAddress);
      if (code && code !== "0x") {
        contractDeployed = true;
        const contract = new ethers.Contract(artifact.contractAddress, artifact.abi, provider);
        totalOnChain = Number(await contract.getTotalTransactions());
      }
    }

    return {
      status: contractDeployed ? "connected" : "contract_missing",
      rpcConnected: true,
      contractDeployed,
      rpcUrl,
      chainId: Number(network.chainId),
      blockNumber,
      contractAddress: artifact ? artifact.contractAddress : null,
      totalOnChainTransactions: totalOnChain,
    };
  } catch (error) {
    return {
      status: "disconnected",
      rpcConnected: false,
      contractDeployed: false,
      rpcUrl,
      chainId: null,
      blockNumber: null,
      contractAddress: artifact ? artifact.contractAddress : null,
      totalOnChainTransactions: 0,
      error: error.message,
    };
  }
}

async function registerTransaction(transactionId, rawHash) {
  if (!transactionId || typeof transactionId !== "string" || !transactionId.trim()) {
    const err = new Error("transactionId wajib diisi.");
    err.statusCode = 422;
    throw err;
  }

  const cleanId = transactionId.trim();
  let bytes32Hash;
  try {
    bytes32Hash = normalizeBytes32Hash(rawHash);
  } catch (validationErr) {
    validationErr.statusCode = 422;
    throw validationErr;
  }

  const { contract, provider } = await getContract(true);

  const alreadyExists = await contract.transactionExists(cleanId);
  if (alreadyExists) {
    const err = new Error(`Transaksi '${cleanId}' sudah terdaftar di blockchain.`);
    err.statusCode = 409;
    err.code = "DUPLICATE_TRANSACTION";
    throw err;
  }

  const tx = await contract.registerTransaction(cleanId, bytes32Hash);
  const receipt = await tx.wait(1);
  const block = await provider.getBlock(receipt.blockNumber);
  const proof = await contract.getTransaction(cleanId);

  return {
    transactionId: proof.transactionId,
    dataHash: proof.dataHash,
    dataHashHex: proof.dataHash.replace(/^0x/, ""),
    blockchainTxHash: receipt.hash,
    blockNumber: Number(receipt.blockNumber),
    timestamp: Number(proof.timestamp),
    registeredAtIso: new Date(Number(proof.timestamp || block.timestamp) * 1000).toISOString(),
    registeredBy: proof.registeredBy,
    exists: Boolean(proof.exists),
  };
}

async function findRegistrationEventMeta(contract, transactionId) {
  const filter = contract.filters.TransactionRegistered(transactionId);
  const logs = await contract.queryFilter(filter, 0, "latest");
  if (!logs || logs.length === 0) {
    return { blockchainTxHash: null, blockNumber: null };
  }
  const latestLog = logs[0];
  return {
    blockchainTxHash: latestLog.transactionHash,
    blockNumber: Number(latestLog.blockNumber),
  };
}

async function getTransaction(transactionId) {
  if (!transactionId || typeof transactionId !== "string" || !transactionId.trim()) {
    const err = new Error("transactionId wajib diisi.");
    err.statusCode = 422;
    throw err;
  }

  const cleanId = transactionId.trim();
  const { contract } = await getContract(false);
  const proof = await contract.getTransaction(cleanId);

  if (!proof.exists) {
    return null;
  }

  const eventMeta = await findRegistrationEventMeta(contract, cleanId);

  return {
    transactionId: proof.transactionId,
    dataHash: proof.dataHash,
    dataHashHex: proof.dataHash.replace(/^0x/, ""),
    timestamp: Number(proof.timestamp),
    registeredAtIso: new Date(Number(proof.timestamp) * 1000).toISOString(),
    registeredBy: proof.registeredBy,
    blockchainTxHash: eventMeta.blockchainTxHash,
    blockNumber: eventMeta.blockNumber,
    exists: true,
  };
}

async function getExplorerRecords() {
  const { contract, provider, artifact } = await getContract(false);
  const network = await provider.getNetwork();
  const currentBlock = await provider.getBlockNumber();
  const ids = await contract.getAllTransactionIds();

  const allEvents = await contract.queryFilter(
    contract.filters.TransactionRegistered(),
    0,
    "latest"
  );

  const eventMap = new Map();
  for (const log of allEvents) {
    const txId = log.args && log.args.transactionId ? log.args.transactionId : null;
    if (txId && !eventMap.has(txId)) {
      eventMap.set(txId, {
        blockchainTxHash: log.transactionHash,
        blockNumber: Number(log.blockNumber),
      });
    }
  }

  const records = [];
  for (let i = ids.length - 1; i >= 0; i--) {
    const txId = ids[i];
    const proof = await contract.getTransaction(txId);
    const meta = eventMap.get(txId) || { blockchainTxHash: null, blockNumber: null };
    records.push({
      transactionId: proof.transactionId,
      dataHash: proof.dataHash,
      dataHashHex: proof.dataHash.replace(/^0x/, ""),
      timestamp: Number(proof.timestamp),
      registeredAtIso: new Date(Number(proof.timestamp) * 1000).toISOString(),
      registeredBy: proof.registeredBy,
      blockchainTxHash: meta.blockchainTxHash,
      blockNumber: meta.blockNumber,
      exists: Boolean(proof.exists),
    });
  }

  return {
    contractAddress: artifact.contractAddress,
    chainId: Number(network.chainId),
    currentBlock,
    total: records.length,
    records,
  };
}

module.exports = {
  checkHealth,
  registerTransaction,
  getTransaction,
  getExplorerRecords,
  normalizeBytes32Hash,
};
