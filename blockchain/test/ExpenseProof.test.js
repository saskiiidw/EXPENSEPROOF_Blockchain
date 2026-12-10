const { expect } = require("chai");
const { ethers } = require("hardhat");

describe("ExpenseProof Smart Contract", function () {
  let expenseProof;
  let owner;
  let registrar;
  let attacker;

  const sampleTxId = "TXN-20261207-0001";
  const sampleHash = ethers.sha256(ethers.toUtf8Bytes("canonical-transaction-75000.00"));
  const tamperedHash = ethers.sha256(ethers.toUtf8Bytes("canonical-transaction-150000.00"));

  beforeEach(async function () {
    [owner, registrar, attacker] = await ethers.getSigners();
    const ExpenseProof = await ethers.getContractFactory("ExpenseProof");
    expenseProof = await ExpenseProof.deploy();
    await expenseProof.waitForDeployment();
  });

  it("sets deployer as owner and authorized registrar", async function () {
    expect(await expenseProof.owner()).to.equal(owner.address);
    expect(await expenseProof.authorizedRegistrars(owner.address)).to.equal(true);
  });

  it("registers a transaction hash and emits TransactionRegistered", async function () {
    const tx = await expenseProof.registerTransaction(sampleTxId, sampleHash);
    const receipt = await tx.wait();
    const block = await ethers.provider.getBlock(receipt.blockNumber);

    await expect(tx)
      .to.emit(expenseProof, "TransactionRegistered")
      .withArgs(sampleTxId, sampleTxId, sampleHash, block.timestamp, owner.address);

    expect(await expenseProof.transactionExists(sampleTxId)).to.equal(true);
    expect(await expenseProof.getTotalTransactions()).to.equal(1n);

    const proof = await expenseProof.getTransaction(sampleTxId);
    expect(proof.transactionId).to.equal(sampleTxId);
    expect(proof.dataHash).to.equal(sampleHash);
    expect(proof.registeredBy).to.equal(owner.address);
    expect(proof.exists).to.equal(true);
  });

  it("rejects duplicate transaction ID registration (immutability)", async function () {
    await expenseProof.registerTransaction(sampleTxId, sampleHash);

    await expect(
      expenseProof.registerTransaction(sampleTxId, tamperedHash)
    ).to.be.revertedWithCustomError(expenseProof, "TransactionAlreadyRegistered")
      .withArgs(sampleTxId);

    const proof = await expenseProof.getTransaction(sampleTxId);
    expect(proof.dataHash).to.equal(sampleHash);
  });

  it("rejects unauthorized callers from registering transactions", async function () {
    await expect(
      expenseProof.connect(attacker).registerTransaction(sampleTxId, sampleHash)
    ).to.be.revertedWithCustomError(expenseProof, "UnauthorizedCaller")
      .withArgs(attacker.address);
  });

  it("allows owner to authorize and revoke another registrar", async function () {
    await expenseProof.setRegistrar(registrar.address, true);
    expect(await expenseProof.authorizedRegistrars(registrar.address)).to.equal(true);

    await expenseProof.connect(registrar).registerTransaction(sampleTxId, sampleHash);
    expect(await expenseProof.transactionExists(sampleTxId)).to.equal(true);

    await expenseProof.setRegistrar(registrar.address, false);
    await expect(
      expenseProof.connect(registrar).registerTransaction("TXN-20261207-0002", sampleHash)
    ).to.be.revertedWithCustomError(expenseProof, "UnauthorizedCaller");
  });

  it("rejects empty transaction ID and zero hash", async function () {
    await expect(
      expenseProof.registerTransaction("", sampleHash)
    ).to.be.revertedWithCustomError(expenseProof, "InvalidTransactionId");

    await expect(
      expenseProof.registerTransaction(sampleTxId, ethers.ZeroHash)
    ).to.be.revertedWithCustomError(expenseProof, "InvalidDataHash");
  });

  it("returns accurate existence and hash verification results", async function () {
    let [existsBefore, matchesBefore] = await expenseProof.verifyTransactionHash(sampleTxId, sampleHash);
    expect(existsBefore).to.equal(false);
    expect(matchesBefore).to.equal(false);

    await expenseProof.registerTransaction(sampleTxId, sampleHash);

    const [existsValid, matchesValid] = await expenseProof.verifyTransactionHash(sampleTxId, sampleHash);
    expect(existsValid).to.equal(true);
    expect(matchesValid).to.equal(true);

    const [existsTampered, matchesTampered] = await expenseProof.verifyTransactionHash(sampleTxId, tamperedHash);
    expect(existsTampered).to.equal(true);
    expect(matchesTampered).to.equal(false);
  });
});
